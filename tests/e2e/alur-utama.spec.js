// @ts-check
import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { IZIN_SAKIT, collectBrowserProblems, dismissBanner, fillIzinSakit, openForm, openPreview } from './helpers.js';

test.describe('Alur utama: beranda sampai unduh PDF', () => {
    test('menelusuri katalog, mengisi formulir, melihat pratinjau, menyalin teks, dan mengunduh PDF', async ({ page, context, browserName }) => {
        const started = Date.now();
        const problems = collectBrowserProblems(page);
        if (browserName === 'chromium') {
            await context.grantPermissions(['clipboard-read', 'clipboard-write']);
        }

        // 1. Beranda -> kategori -> surat (UC-01)
        await page.goto('/');
        await dismissBanner(page);
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Surat rapi');
        await page.getByRole('link', { name: 'Surat Izin', exact: true }).first().click();
        await expect(page).toHaveURL(/\/kategori\/surat-izin$/);
        await page.getByRole('link', { name: /Surat Izin Sakit/ }).first().click();
        await expect(page).toHaveURL(new RegExp(`${IZIN_SAKIT.path}$`));
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Surat Izin Sakit');
        await dismissBanner(page);

        // 2. Isi formulir (UC-04) dan lihat pratinjau langsung (UC-05)
        await fillIzinSakit(page);
        await openPreview(page);
        await expect(page.locator('#panel-preview')).toContainText(IZIN_SAKIT.nama);
        await expect(page.locator('#panel-preview')).toContainText(IZIN_SAKIT.kota);
        await expect(page.locator('#panel-preview')).not.toContainText('[Nama lengkap]');

        // 3. Salin teks (UC-07)
        const copyButton = page.getByRole('button', { name: 'Salin teks surat' });
        await copyButton.click();
        await expect(page.getByRole('button', { name: 'Tersalin' })).toBeVisible();
        if (browserName === 'chromium') {
            const clipboard = await page.evaluate(() => navigator.clipboard.readText());
            expect(clipboard).toContain(IZIN_SAKIT.nama);
            expect(clipboard).toContain('Dengan hormat,');
            expect(clipboard).not.toContain('[');
        }

        // 4. Unduh PDF (UC-06)
        const [download] = await Promise.all([
            page.waitForEvent('download'),
            page.getByRole('button', { name: 'Unduh PDF' }).click(),
        ]);
        expect(download.suggestedFilename()).toBe('surat-izin-sakit.pdf');
        const path = await download.path();
        const bytes = readFileSync(path);
        expect(bytes.subarray(0, 5).toString('latin1')).toBe('%PDF-');
        expect(bytes.length).toBeGreaterThan(1000);

        // Halaman tetap di tempat dan isian tidak hilang
        await openForm(page);
        await expect(page.getByLabel('Nama lengkap')).toHaveValue(IZIN_SAKIT.nama);

        // Metrik PRD: dari buka halaman sampai unduh kurang dari 90 detik
        expect(Date.now() - started).toBeLessThan(90_000);
        expect(problems, problems.join('\n')).toEqual([]);
    });

    test('pratinjau berubah saat mengetik dan penanda label hilang setelah diisi', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await openPreview(page);
        await expect(page.locator('#panel-preview')).toContainText('[Nama lengkap]');

        await openForm(page);
        await page.getByLabel('Nama lengkap').fill('Andi Pratama');
        await openPreview(page);
        await expect(page.locator('#panel-preview')).toContainText('Andi Pratama');
        await expect(page.locator('#panel-preview')).not.toContainText('[Nama lengkap]');
    });

    test('isian berisi HTML tampil sebagai teks, bukan markup', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await page.getByLabel('Nama lengkap').fill('<b>Tebal</b><img src=x onerror=alert(1)>');
        await openPreview(page);

        await expect(page.locator('#panel-preview')).toContainText('<b>Tebal</b>');
        await expect(page.locator('#panel-preview b')).toHaveCount(0);
        await expect(page.locator('#panel-preview img')).toHaveCount(0);
    });
});

test.describe('Validasi', () => {
    test('unduh dengan isian kosong menampilkan galat berbahasa Indonesia dan tidak mengunduh', async ({ page }) => {
        let downloaded = false;
        page.on('download', () => {
            downloaded = true;
        });

        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await openPreview(page);
        await page.getByRole('button', { name: 'Unduh PDF' }).click();

        await expect(page.getByText('Nama lengkap wajib diisi.')).toBeVisible();
        await expect(page.getByText('Kota tempat surat dibuat wajib diisi.')).toBeVisible();
        expect(downloaded).toBe(false);
    });

    test('tanggal selesai sebelum tanggal mulai ditolak', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await page.getByLabel('Tidak hadir mulai tanggal').fill('2026-11-20');
        await page.getByLabel('Sampai dengan tanggal').fill('2026-11-19');

        await expect(page.getByText(/harus sama dengan atau setelah/)).toBeVisible();
    });

    test('NIK yang bukan 16 angka ditolak pada surat kuasa', async ({ page }) => {
        await page.goto('/surat-kuasa');
        await dismissBanner(page);
        await page.getByLabel('NIK pemberi kuasa').fill('12345');
        await page.getByLabel('Nama pemberi kuasa').click();

        await expect(page.getByText(/16 angka/)).toBeVisible();
    });
});

test.describe('Navigasi dan halaman galat', () => {
    test('slug yang tidak ada menampilkan 404 ramah dan noindex', async ({ page }) => {
        const response = await page.goto('/surat-tidak-ada');
        expect(response?.status()).toBe(404);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Halaman tidak ditemukan');
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    });

    test('tautan footer menuju halaman statis yang valid', async ({ page }) => {
        await page.goto('/');
        await dismissBanner(page);
        for (const name of ['Tentang', 'Kontak', 'Kebijakan privasi', 'Syarat penggunaan']) {
            await page.goto('/');
            await page.locator('footer').getByRole('link', { name, exact: true }).click();
            await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        }
    });
});
