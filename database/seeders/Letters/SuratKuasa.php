<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratKuasa implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-administrasi',
            'title' => 'Surat Kuasa',
            'slug' => 'surat-kuasa',
            'meta_title' => 'Contoh Surat Kuasa dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat kuasa untuk mengurus dokumen atau keperluan lain. Isi data pemberi dan penerima kuasa, lihat hasilnya, lalu unduh PDF A4.',
            'intro' => 'Surat kuasa dipakai untuk memberi wewenang kepada orang lain agar mewakili Anda dalam suatu keperluan. Isi data kedua pihak dan keperluannya, surat akan tersusun otomatis.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                Fields::text('pemberi_nama', 'Nama pemberi kuasa', true, 'Contoh: Rina Maharani'),
                Fields::nik('pemberi_nik', 'NIK pemberi kuasa'),
                Fields::text('pemberi_alamat', 'Alamat pemberi kuasa', true, 'Contoh: Jl. Mawar No. 3, Bandung', null, 150),
                Fields::text('pemberi_pekerjaan', 'Pekerjaan pemberi kuasa', false, null, 'Boleh dikosongkan.'),
                Fields::text('penerima_nama', 'Nama penerima kuasa', true, 'Contoh: Andi Pratama'),
                Fields::nik('penerima_nik', 'NIK penerima kuasa'),
                Fields::text('penerima_alamat', 'Alamat penerima kuasa', true, 'Contoh: Jl. Melati No. 8, Bandung', null, 150),
                Fields::text('penerima_pekerjaan', 'Pekerjaan penerima kuasa', false, null, 'Boleh dikosongkan.'),
                Fields::textarea('keperluan', 'Hal yang dikuasakan', true, 'Contoh: mengambil Buku Pemilik Kendaraan Bermotor (BPKB) atas nama pemberi kuasa di kantor pembiayaan.', 'Jelaskan sespesifik mungkin.', 600),
                Fields::date('berlaku_sampai', 'Berlaku sampai tanggal', false, null, 'Boleh dikosongkan.', 'after_or_equal:tanggal_surat'),
            ]],
            'format_options' => [
                'has_letterhead' => true,
                'letterhead_default' => true,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => false,
                'title' => 'SURAT KUASA',
                'salutation' => '',
                'date_position' => 'bottom',
                'cosigner_closing' => 'Penerima Kuasa,',
                'cosigner_name' => '{{ penerima_nama }}',
                'closing' => 'Pemberi Kuasa,',
                'signer' => '{{ pemberi_nama }}',
            ],
            'body_template' => <<<'TPL'
Yang bertanda tangan di bawah ini:

Nama: {{ pemberi_nama }}\
NIK: {{ pemberi_nik }}\
Alamat: {{ pemberi_alamat }}{{#if pemberi_pekerjaan}}\
Pekerjaan: {{ pemberi_pekerjaan }}{{/if}}

selanjutnya disebut sebagai PEMBERI KUASA, dengan ini memberikan kuasa kepada:

Nama: {{ penerima_nama }}\
NIK: {{ penerima_nik }}\
Alamat: {{ penerima_alamat }}{{#if penerima_pekerjaan}}\
Pekerjaan: {{ penerima_pekerjaan }}{{/if}}

selanjutnya disebut sebagai PENERIMA KUASA.

Untuk dan atas nama Pemberi Kuasa, Penerima Kuasa diberi kuasa khusus untuk:

{{ keperluan }}

{{#if berlaku_sampai}}Surat kuasa ini berlaku sampai dengan {{ berlaku_sampai }}.

{{/if}}Demikian surat kuasa ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.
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
            'pemberi_nama' => 'Rina Maharani',
            'pemberi_nik' => '1234567890123456',
            'pemberi_alamat' => 'Jl. Mawar No. 3, Bandung',
            'pemberi_pekerjaan' => 'Karyawan swasta',
            'penerima_nama' => 'Andi Pratama',
            'penerima_nik' => '6543210987654321',
            'penerima_alamat' => 'Jl. Melati No. 8, Bandung',
            'penerima_pekerjaan' => 'Wiraswasta',
            'keperluan' => 'Mengambil Buku Pemilik Kendaraan Bermotor (BPKB) atas nama pemberi kuasa di kantor pembiayaan.',
            'berlaku_sampai' => '2026-12-18',
        ];
    }
}
