// @ts-check
import { expect, test } from '@playwright/test';
import { PUBLIC_PATHS, dismissBanner } from './helpers.js';

const WIDTHS = [320, 360, 390, 768, 1024, 1280];

test.describe('Responsif: tidak ada scroll horizontal', () => {
    for (const width of WIDTHS) {
        test(`lebar ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            for (const path of PUBLIC_PATHS) {
                await page.goto(path);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect(overflow, `${path} meluap ${overflow}px pada lebar ${width}`).toBeLessThanOrEqual(1);
            }
        });
    }

    test('halaman surat tetap tidak meluap setelah mengisi data panjang tanpa spasi', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 800 });
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);
        await page.getByLabel('Nama lengkap').fill('A'.repeat(90));
        await page.getByRole('button', { name: 'Pratinjau', exact: true }).click();

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(1);
    });
});

test.describe('Target sentuh minimal 44 px (layar sempit)', () => {
    test('kontrol interaktif di halaman surat dan beranda', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 740 });

        for (const path of ['/', '/surat-izin-sakit', '/kategori/surat-izin']) {
            await page.goto(path);
            await dismissBanner(page);

            const tooSmall = await page.evaluate(() => {
                const selector = 'button, input:not([type="hidden"]), select, textarea, summary, nav a, footer a, header a, a.btn, main ul a';
                const result = [];
                document.querySelectorAll(selector).forEach((element) => {
                    // Tautan di dalam paragraf (inline) dikecualikan dari WCAG 2.5.8.
                    if (element.closest('.prose, p')) {
                        return;
                    }
                    const rect = element.getBoundingClientRect();
                    const style = getComputedStyle(element);
                    if (rect.width === 0 || rect.height === 0 || style.visibility === 'hidden' || style.display === 'none') {
                        return;
                    }
                    if (rect.height < 43.5) {
                        result.push(`${element.tagName.toLowerCase()} "${(element.textContent || element.getAttribute('aria-label') || '').trim().slice(0, 30)}" tinggi ${Math.round(rect.height)}px`);
                    }
                });

                return result;
            });

            expect(tooSmall, `${path}: ${tooSmall.join('; ')}`).toEqual([]);
        }
    });
});

test.describe('Pengalih Formulir/Pratinjau di layar sempit', () => {
    test('hanya satu panel tampil dan isian tidak hilang saat berpindah', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 740 });
        await page.goto('/surat-izin-sakit');
        await dismissBanner(page);

        await expect(page.locator('#panel-form')).toBeVisible();
        await expect(page.locator('#panel-preview')).toBeHidden();

        await page.getByLabel('Nama lengkap').fill('Rina Maharani');
        const preview = page.getByRole('button', { name: 'Pratinjau', exact: true });
        await preview.click();
        await expect(preview).toHaveAttribute('aria-pressed', 'true');
        await expect(page.locator('#panel-form')).toBeHidden();
        await expect(page.locator('#panel-preview')).toBeVisible();

        await page.getByRole('button', { name: 'Formulir', exact: true }).click();
        await expect(page.getByLabel('Nama lengkap')).toHaveValue('Rina Maharani');
    });

    test('di layar lebar kedua panel tampil dan pengalih tersembunyi', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/surat-izin-sakit');

        await expect(page.locator('#panel-form')).toBeVisible();
        await expect(page.locator('#panel-preview')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Pratinjau', exact: true })).toBeHidden();
    });
});
