// @ts-check

/** Surat izin sakit memakai data contoh ini (sama dengan Database\Seeders\Letters\SuratIzinSakit::sample()). */
export const IZIN_SAKIT = {
    path: '/surat-izin-sakit',
    kota: 'Bandung',
    tujuan: 'Bapak/Ibu Wali Kelas VII-B',
    nama: 'Rina Maharani',
};

/** Slug 10 surat MVP. */
export const SLUGS = [
    'surat-izin-tidak-masuk-sekolah',
    'surat-izin-tidak-masuk-kerja',
    'surat-izin-sakit',
    'surat-lamaran-kerja',
    'surat-pengunduran-diri',
    'surat-kuasa',
    'surat-pernyataan',
    'surat-keterangan-domisili',
    'surat-permohonan-cuti',
    'surat-pengajuan-magang',
];

export const PUBLIC_PATHS = ['/', '/kategori/surat-izin', '/tentang', '/kontak', '/kebijakan-privasi', '/syarat-penggunaan', ...SLUGS.map((s) => `/${s}`)];

/** Layar sempit memakai pengalih Formulir/Pratinjau; layar lebar menampilkan keduanya. */
export function isNarrow(page) {
    const size = page.viewportSize();

    return !size || size.width < 1024;
}

export async function openPreview(page) {
    if (isNarrow(page)) {
        await page.getByRole('button', { name: 'Pratinjau', exact: true }).click();
    }
}

export async function openForm(page) {
    if (isNarrow(page)) {
        await page.getByRole('button', { name: 'Formulir', exact: true }).click();
    }
}

export async function fillIzinSakit(page, data = IZIN_SAKIT) {
    await page.getByLabel('Kota tempat surat dibuat').fill(data.kota);
    await page.getByLabel('Ditujukan kepada').fill(data.tujuan);
    await page.getByLabel('Nama lengkap').fill(data.nama);
}

/** Cookie banner menutupi bagian bawah layar; sepakati dulu agar tidak menghalangi klik. */
export async function dismissBanner(page) {
    const banner = page.locator('#cookie-banner');
    if (await banner.isVisible()) {
        await banner.getByRole('button').first().click();
        await banner.waitFor({ state: 'hidden' });
    }
}

/** Kumpulkan galat JavaScript dan pesan CSP selama pengujian berjalan. */
export function collectBrowserProblems(page) {
    const problems = [];
    page.on('pageerror', (error) => problems.push(`pageerror: ${error.message}`));
    page.on('console', (message) => {
        const text = message.text();
        if (message.type() === 'error' || /content security policy/i.test(text)) {
            problems.push(`console.${message.type()}: ${text}`);
        }
    });

    return problems;
}
