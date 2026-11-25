<?php

declare(strict_types=1);

/*
 * Pengaturan situs. Semua bisa diubah lewat .env tanpa menyentuh kode.
 * Iklan dan analitik mati selama ID-nya kosong (aman untuk lokal dan staging).
 */
return [
    'name' => env('SITE_NAME', 'SuratKilat'),

    // Nama pengelola; ditampilkan di halaman Tentang dan Kebijakan Privasi bila diisi.
    'owner' => env('SITE_OWNER', ''),

    // Alamat email kontak yang tampil di halaman Kontak dan Kebijakan Privasi.
    'contact_email' => env('SITE_CONTACT_EMAIL', 'halo@suratkilat.example'),

    // Tanggal pembaruan terakhir kebijakan privasi dan syarat penggunaan.
    'legal_updated' => env('SITE_LEGAL_UPDATED', '19 November 2026'),

    // Lama log server disimpan (hari). Angka ini hanya dikutip di Kebijakan Privasi:
    // atur rotasi log di server agar sesuai (lihat panduan hari 7).
    'log_retention_days' => (int) env('SITE_LOG_RETENTION_DAYS', 30),

    // Banner persetujuan cookie (FR-09, UC-09).
    'cookie_banner' => (bool) env('SITE_COOKIE_BANNER', true),

    'adsense' => [
        // Contoh: ca-pub-1234567890123456. Kosong = tidak ada iklan sama sekali.
        'client' => env('ADSENSE_CLIENT'),
        // ID unit iklan untuk slot di sela konten.
        'slot_content' => env('ADSENSE_SLOT_CONTENT'),
    ],

    'analytics' => [
        // Contoh: G-XXXXXXXXXX. Hanya dimuat setelah pengunjung menyetujui.
        'ga4' => env('GA4_ID'),
    ],
];
