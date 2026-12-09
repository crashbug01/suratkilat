// @ts-check
import { expect, test } from '@playwright/test';
import { PUBLIC_PATHS, collectBrowserProblems, dismissBanner, fillIzinSakit } from './helpers.js';

const THIRD_PARTY = /googlesyndication\.com|googletagmanager\.com|google-analytics\.com|doubleclick\.net/;

test.describe('Persetujuan cookie', () => {
    test('banner tampil pada kunjungan pertama, hilang setelah dipilih, dan tetap hilang setelah muat ulang', async ({ page }) => {
        await page.goto('/');
        const banner = page.locator('#cookie-banner');
        await expect(banner).toBeVisible();

        await banner.getByRole('button').first().click();
        await expect(banner).toBeHidden();

        const stored = await page.evaluate(() => JSON.parse(localStorage.getItem('sk_consent') || 'null'));
        expect(stored).toMatchObject({ v: 1 });
        expect(typeof stored.ts).toBe('number');

        await page.reload();
        await expect(banner).toBeHidden();
    });

    test('Pengaturan cookie di footer membuka kembali banner', async ({ page }) => {
        await page.goto('/');
        await dismissBanner(page);

        await page.locator('footer').getByRole('button', { name: 'Pengaturan cookie' }).click();
        await expect(page.locator('#cookie-banner')).toBeVisible();
    });

    test('tidak ada permintaan ke layanan pihak ketiga sebelum atau sesudah memilih (konfigurasi bawaan tanpa iklan)', async ({ page }) => {
        const external = [];
        page.on('request', (request) => {
            if (THIRD_PARTY.test(request.url())) {
                external.push(request.url());
            }
        });

        await page.goto('/surat-izin-sakit');
        await page.waitForLoadState('networkidle');
        await dismissBanner(page);
        await page.waitForTimeout(500);

        expect(external).toEqual([]);
    });

    test('pilihan yang kedaluwarsa atau rusak diperlakukan sebagai belum memilih', async ({ page }) => {
        await page.goto('/');
        await page.evaluate(() => localStorage.setItem('sk_consent', '{"v":1,"ads":true,"ts":1}'));
        await page.reload();
        await expect(page.locator('#cookie-banner')).toBeVisible();

        await page.evaluate(() => localStorage.setItem('sk_consent', 'bukan json'));
        await page.reload();
        await expect(page.locator('#cookie-banner')).toBeVisible();
    });
});

test.describe('Keamanan', () => {
    test('respons membawa header keamanan dasar', async ({ request }) => {
        for (const path of ['/', '/surat-izin-sakit', '/tentang']) {
            const response = await request.get(path);
            const headers = response.headers();
            expect(headers['x-content-type-options'], path).toBe('nosniff');
            expect(headers['x-frame-options'], path).toBe('DENY');
            expect(headers['referrer-policy'], path).toBe('strict-origin-when-cross-origin');
            expect(headers['permissions-policy'], path).toContain('camera=()');
        }
    });

    test('robots.txt dan sitemap.xml tersedia', async ({ request }) => {
        const robots = await request.get('/robots.txt');
        expect(robots.status()).toBe(200);
        expect(robots.headers()['content-type']).toContain('text/plain');

        const sitemap = await request.get('/sitemap.xml');
        expect(sitemap.status()).toBe(200);
        expect(sitemap.headers()['content-type']).toContain('xml');
        expect(await sitemap.text()).toContain('/surat-izin-sakit');
    });

    test('alur formulir berjalan tanpa galat JavaScript atau pelanggaran CSP', async ({ page }) => {
        // Bila server mengirim CSP (report-only atau enforce), pelanggaran muncul sebagai pesan konsol.
        const problems = collectBrowserProblems(page);

        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await fillIzinSakit(page);
        await page.getByRole('button', { name: 'Pratinjau', exact: true }).click().catch(() => {});
        await expect(page.locator('#panel-preview')).toContainText('Rina Maharani');

        expect(problems, problems.join('\n')).toEqual([]);
    });

    test('halaman publik lain tidak menghasilkan galat konsol', async ({ page }) => {
        for (const path of PUBLIC_PATHS.filter((p) => !p.startsWith('/surat-'))) {
            const problems = collectBrowserProblems(page);
            await page.goto(path);
            await page.waitForLoadState('networkidle');
            expect(problems, `${path}\n${problems.join('\n')}`).toEqual([]);
        }
    });

    test('data terstruktur JSON-LD valid di setiap halaman surat', async ({ page }) => {
        for (const path of PUBLIC_PATHS.filter((p) => p.startsWith('/surat-'))) {
            await page.goto(path);
            const blocks = await page.locator('script[type="application/ld+json"]').allTextContents();
            expect(blocks.length, path).toBeGreaterThanOrEqual(2);
            for (const block of blocks) {
                const data = JSON.parse(block);
                expect(data['@context']).toBe('https://schema.org');
            }
        }
    });
});
