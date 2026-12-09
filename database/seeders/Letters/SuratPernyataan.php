<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratPernyataan implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-administrasi',
            'title' => 'Surat Pernyataan',
            'slug' => 'surat-pernyataan',
            'meta_title' => 'Contoh Surat Pernyataan dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat pernyataan bermaterai atau biasa dengan format baku. Isi data diri dan isi pernyataan, lihat hasilnya, lalu unduh PDF A4.',
            'intro' => 'Surat pernyataan memuat pernyataan sepihak yang Anda buat atas nama sendiri. Tulis data diri dan isi pernyataan, surat akan tersusun otomatis dengan format baku.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Rina Maharani', autocomplete: 'name'),
                Fields::nik('nik', 'NIK'),
                Fields::text('tempat_lahir', 'Tempat lahir', true, 'Contoh: Bandung', null, 60),
                Fields::date('tanggal_lahir', 'Tanggal lahir', true, autocomplete: 'bday'),
                Fields::text('pekerjaan', 'Pekerjaan', false, null, 'Boleh dikosongkan.'),
                Fields::text('alamat', 'Alamat', true, 'Contoh: Jl. Mawar No. 3, Bandung', null, 150, autocomplete: 'street-address'),
                Fields::textarea('isi_pernyataan', 'Isi pernyataan', true, 'Contoh: Bahwa seluruh dokumen yang saya serahkan untuk keperluan pendaftaran adalah benar dan sah.', 'Tulis pernyataan dengan jelas. Boleh lebih dari satu baris.', 1200),
            ]],
            'format_options' => [
                'has_letterhead' => true,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => false,
                'title' => 'SURAT PERNYATAAN',
                'salutation' => '',
                'date_position' => 'bottom',
                'closing' => 'Yang membuat pernyataan,',
                'signer' => '{{ nama }}',
            ],
            'body_template' => <<<'TPL'
Yang bertanda tangan di bawah ini:

Nama: {{ nama }}\
NIK: {{ nik }}\
Tempat, tanggal lahir: {{ tempat_lahir }}, {{ tanggal_lahir }}{{#if pekerjaan}}\
Pekerjaan: {{ pekerjaan }}{{/if}}\
Alamat: {{ alamat }}

dengan ini menyatakan dengan sebenarnya bahwa:

{{ isi_pernyataan }}

Demikian surat pernyataan ini saya buat dengan sebenar-benarnya dalam keadaan sadar dan tanpa paksaan
dari pihak mana pun. Apabila di kemudian hari pernyataan ini terbukti tidak benar, saya bersedia
menerima konsekuensi sesuai ketentuan yang berlaku.
TPL,
            'guide_content' => null,
            'faqs' => [],
        ];
    }

    public static function sample(): array
    {
        return [
            'kota' => 'Bandung',
            'tanggal_surat' => '2026-11-18',
            'nama' => 'Rina Maharani',
            'nik' => '1234567890123456',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2000-05-05',
            'pekerjaan' => 'Karyawan swasta',
            'alamat' => 'Jl. Mawar No. 3, Bandung',
            'isi_pernyataan' => 'Seluruh dokumen yang saya serahkan untuk keperluan pendaftaran adalah benar, sah, dan dapat dipertanggungjawabkan.',
        ];
    }
}
