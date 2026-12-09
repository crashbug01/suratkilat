<?php

declare(strict_types=1);

return [
    /*
     | Content-Security-Policy (S6-03). Mode:
     |   off          tidak mengirim header (bawaan di luar produksi, agar Vite dev server dan debugging tidak terganggu)
     |   report-only  melaporkan pelanggaran tanpa memblokir (bawaan di produksi; pakai dulu sebelum enforce)
     |   enforce      memblokir pelanggaran. Bila AdSense dikonfigurasi, tetap dikirim sebagai report-only
     |                karena Google hanya mendukung CSP strict berbasis nonce (lihat CspPolicy).
     */
    'csp' => [
        'mode' => env('CSP_MODE', env('APP_ENV') === 'production' ? 'report-only' : 'off'),
        'report_uri' => env('CSP_REPORT_URI', '/csp-report'),
    ],

    /*
     | HTTP Strict Transport Security: hanya dikirim di produksi pada permintaan HTTPS.
     | Mulai dengan max_age kecil (mis. 300) saat peluncuran pertama, naikkan bertahap bila HTTPS sudah stabil.
     | Jangan mengaktifkan include_subdomains kecuali SEMUA subdomain sudah HTTPS. "preload" sengaja tidak dipakai.
     */
    'hsts' => [
        'enabled' => (bool) env('HSTS_ENABLED', true),
        'max_age' => (int) env('HSTS_MAX_AGE', 86400),
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', false),
    ],
];
