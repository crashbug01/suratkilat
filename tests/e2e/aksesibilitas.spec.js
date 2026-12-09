// @ts-check
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { PUBLIC_PATHS, dismissBanner } from './helpers.js';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

function summarize(violations) {
    return violations.map((v) => `${v.id} (${v.impact}): ${v.nodes.length} elemen, mis. ${v.nodes[0]?.target.join(' ')}`).join('\n');
}

test.describe('Aksesibilitas otomatis (axe, WCAG 2.1 AA)', () => {
    for (const path of PUBLIC_PATHS) {
        test(`tanpa pelanggaran: ${path}`, async ({ page }) => {
            await page.goto(path);
            const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
            expect(results.violations, summarize(results.violations)).toEqual([]);
        });
    }

    test('halaman 404', async ({ page }) => {
        await page.goto('/tidak-ada');
        const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        expect(results.violations, summarize(results.violations)).toEqual([]);
    });

    test('halaman surat saat galat validasi tampil', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await page.getByRole('button', { name: 'Unduh PDF' }).click();
        await expect(page.getByText('Nama lengkap wajib diisi.')).toBeVisible();

        const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        expect(results.violations, summarize(results.violations)).toEqual([]);
    });

    test('halaman surat dengan banner cookie tampil', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await expect(page.locator('#cookie-banner')).toBeVisible();

        const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        expect(results.violations, summarize(results.violations)).toEqual([]);
    });
});

test.describe('Keyboard', () => {
    test('Tab pertama menuju tautan lewati ke konten', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await page.keyboard.press('Tab');

        const focused = page.locator(':focus');
        await expect(focused).toHaveText('Lewati ke konten');
        await expect(focused).toBeVisible();
    });

    test('formulir dapat diisi hanya dengan keyboard dan fokus selalu terlihat', async ({ page }) => {
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);

        await page.getByLabel('Kota tempat surat dibuat').focus();
        await page.keyboard.type('Bandung');
        await page.keyboard.press('Tab'); // tanggal
        await page.keyboard.press('Tab'); // ditujukan kepada
        await page.keyboard.type('Bapak/Ibu Wali Kelas');

        const outline = await page.evaluate(() => {
            const style = getComputedStyle(document.activeElement);

            return { outlineStyle: style.outlineStyle, outlineWidth: style.outlineWidth, boxShadow: style.boxShadow };
        });
        const visibleFocus = outline.outlineStyle !== 'none' && outline.outlineWidth !== '0px' || outline.boxShadow !== 'none';
        expect(visibleFocus, JSON.stringify(outline)).toBe(true);
    });

    test('tombol Enter di kolom teks tidak mengirim form maupun mengunduh', async ({ page }) => {
        let downloaded = false;
        page.on('download', () => {
            downloaded = true;
        });
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await page.getByLabel('Nama lengkap').fill('Rina');
        await page.keyboard.press('Enter');

        await page.waitForTimeout(500);
        expect(downloaded).toBe(false);
        await expect(page).toHaveURL(/\/surat-izin-sakit$/);
    });

    test('banner cookie dapat dioperasikan dengan keyboard', async ({ page }) => {
        await page.goto('/');
        const banner = page.locator('#cookie-banner');
        await expect(banner).toBeVisible();

        await banner.getByRole('button').first().focus();
        await page.keyboard.press('Enter');
        await expect(banner).toBeHidden();
    });
});

test.describe('Zoom dan pembesaran teks', () => {
    test('tata letak tetap terpakai pada zoom 200% di lebar 1280 px', async ({ page }) => {
        await page.setViewportSize({ width: 640, height: 800 }); // setara 1280 px pada zoom 200%
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(1);
        await expect(page.getByRole('button', { name: 'Pratinjau', exact: true })).toBeVisible();
    });
});
