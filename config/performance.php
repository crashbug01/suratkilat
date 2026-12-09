<?php

declare(strict_types=1);

return [
    /*
     | Cache halaman penuh untuk halaman publik yang bebas token (beranda, kategori, halaman statis).
     | Halaman surat TIDAK pernah di-cache penuh karena memuat token CSRF dan komponen Livewire.
     | Mati secara bawaan (lokal dan tes); aktifkan di produksi dengan PAGE_CACHE=true.
     */
    'page_cache' => [
        'enabled' => (bool) env('PAGE_CACHE', false),
        'ttl' => (int) env('PAGE_CACHE_TTL', 3600),
    ],

    // Lama cache potongan kecil (footer, hasil Markdown panduan), dalam detik.
    'fragment_ttl' => (int) env('FRAGMENT_CACHE_TTL', 86400),
];
