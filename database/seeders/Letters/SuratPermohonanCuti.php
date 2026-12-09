<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratPermohonanCuti implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-pekerjaan',
            'title' => 'Surat Permohonan Cuti',
            'slug' => 'surat-permohonan-cuti',
            'meta_title' => 'Contoh Surat Permohonan Cuti dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat permohonan cuti tahunan, cuti melahirkan, atau cuti lain. Isi formulir singkat, lihat hasilnya langsung, lalu unduh PDF A4.',
            'intro' => 'Surat permohonan cuti diajukan kepada atasan atau bagian SDM sebelum Anda mengambil cuti. Isi jenis cuti dan tanggalnya, surat tersusun otomatis dengan format baku.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                ...Fields::recipient('Contoh: Bapak/Ibu Manajer HRD', true, 'Nama perusahaan atau instansi'),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Andi Pratama', autocomplete: 'name'),
                Fields::text('jabatan', 'Jabatan', true, 'Contoh: Staf Administrasi'),
                Fields::text('nomor_induk', 'NIP atau nomor induk karyawan', false, null, 'Boleh dikosongkan.', 30),
                Fields::text('jenis_cuti', 'Jenis cuti', true, 'Contoh: cuti tahunan', 'Tulis dengan huruf kecil, misalnya cuti tahunan atau cuti melahirkan.', 60),
                Fields::date('tanggal_mulai', 'Cuti mulai tanggal', true),
                Fields::date('tanggal_selesai', 'Cuti sampai dengan tanggal', true, null, null, 'after_or_equal:tanggal_mulai'),
                Fields::date('tanggal_masuk', 'Mulai bekerja kembali pada', false, null, 'Boleh dikosongkan.', 'after:tanggal_selesai'),
                Fields::text('alasan', 'Keperluan cuti', false, 'Contoh: keperluan keluarga', 'Boleh dikosongkan. Tulis dengan huruf kecil.', 150),
                Fields::text('pengganti', 'Rekan yang menggantikan tugas', false, 'Contoh: Sari Wulandari', 'Boleh dikosongkan.'),
                Fields::text('kontak', 'Kontak selama cuti', false, 'Contoh: 081234567890', 'Boleh dikosongkan.', 60),
            ]],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => true,
                'perihal' => 'Permohonan cuti',
                'recipient' => ['Yth. {{ tujuan_jabatan }}', '{{ tujuan_instansi }}', 'di tempat'],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama }}',
            ],
            'body_template' => <<<'TPL'
Saya yang bertanda tangan di bawah ini:

Nama: {{ nama }}\
Jabatan: {{ jabatan }}{{#if nomor_induk}}\
Nomor induk: {{ nomor_induk }}{{/if}}

dengan ini mengajukan permohonan {{ jenis_cuti }} mulai {{ tanggal_mulai }} sampai dengan
{{ tanggal_selesai }}{{#if alasan}} untuk {{ alasan }}{{/if}}.{{#if tanggal_masuk}} Saya akan kembali bekerja
pada {{ tanggal_masuk }}.{{/if}}{{#if pengganti}} Selama cuti, tugas saya akan dibantu oleh {{ pengganti }}.{{/if}}{{#if kontak}}
Selama cuti, saya dapat dihubungi melalui {{ kontak }}.{{/if}}

Demikian permohonan ini saya sampaikan. Atas perhatian dan persetujuan Bapak/Ibu,
saya ucapkan terima kasih.
TPL,
            'guide_content' => null,
            'faqs' => [],
        ];
    }

    public static function sample(): array
    {
        return [
            'kota' => 'Surabaya',
            'tanggal_surat' => '2026-11-18',
            'tujuan_jabatan' => 'Bapak/Ibu Manajer HRD',
            'tujuan_instansi' => 'PT Maju Bersama Sejahtera',
            'nama' => 'Andi Pratama',
            'jabatan' => 'Staf Administrasi',
            'nomor_induk' => '2021-0457',
            'jenis_cuti' => 'cuti tahunan',
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-31',
            'tanggal_masuk' => '2027-01-04',
            'alasan' => 'keperluan keluarga',
            'pengganti' => 'Sari Wulandari',
            'kontak' => '081234567890',
        ];
    }
}
