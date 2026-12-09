// @ts-check
import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8000';

/**
 * Uji end-to-end (S6-04). Tiga profil: ponsel 360 px (lebar terkecil yang didukung PRD), ponsel umum,
 * dan desktop. Secara bawaan menjalankan `php artisan serve`; set E2E_BASE_URL untuk menguji server lain
 * (mis. staging). Basis data harus sudah di-seed: php artisan migrate:fresh --seed
 */
export default defineConfig({
    testDir: './tests/e2e',
    timeout: 45_000,
    expect: { timeout: 8_000 },
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'ponsel-360', use: { ...devices['Pixel 5'], viewport: { width: 360, height: 740 } } },
        { name: 'ponsel', use: { ...devices['Pixel 5'] } },
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } } },
    ],
    webServer: process.env.E2E_BASE_URL
        ? undefined
        : {
              command: 'php artisan serve --host=127.0.0.1 --port=8000',
              url: baseURL,
              reuseExistingServer: !process.env.CI,
              timeout: 60_000,
          },
});
