<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratIzinKerja implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-izin',
            'title' => 'Surat Izin Tidak Masuk Kerja',
            'slug' => 'surat-izin-tidak-masuk-kerja',
            'meta_title' => 'Contoh Surat Izin Tidak Masuk Kerja dan Pembuatnya, Unduh PDF',
            'meta_description' => 'Buat surat izin tidak masuk kerja untuk keperluan keluarga atau pribadi. Isi formulir singkat, lihat hasilnya langsung, lalu unduh PDF A4.',
            'intro' => 'Surat izin tidak masuk kerja dipakai untuk memberitahukan atasan atau bagian SDM bahwa Anda tidak dapat bekerja pada tanggal tertentu. Isi formulir di bawah untuk menyusunnya.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                ...Fields::recipient('Contoh: Bapak/Ibu Manajer HRD', true, 'Nama perusahaan'),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Andi Pratama', autocomplete: 'name'),
                Fields::text('jabatan', 'Jabatan', true, 'Contoh: Staf Administrasi'),
                Fields::text('divisi', 'Divisi atau departemen', false, 'Contoh: Keuangan', 'Boleh dikosongkan.'),
                Fields::text('alasan', 'Alasan izin', true, 'Contoh: menghadiri pernikahan saudara kandung', 'Tulis dengan huruf kecil, melanjutkan kalimat "karena ...".', 150),
                Fields::date('tanggal_mulai', 'Tidak masuk mulai tanggal', true, 'today'),
                Fields::date('tanggal_selesai', 'Sampai dengan tanggal', false, null, 'Kosongkan bila hanya satu hari.', 'after_or_equal:tanggal_mulai'),
                Fields::text('pengganti', 'Rekan yang membantu pekerjaan', false, 'Contoh: Sari Wulandari', 'Boleh dikosongkan.'),
            ]],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => true,
                'perihal' => 'Izin tidak masuk kerja',
                'recipient' => ['Yth. {{ tujuan_jabatan }}', '{{ tujuan_instansi }}', 'di tempat'],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama }}',
            ],
            'body_template' => <<<'TPL'
Saya yang bertanda tangan di bawah ini:

Nama: {{ nama }}\
Jabatan: {{ jabatan }}{{#if divisi}}\
Divisi: {{ divisi }}{{/if}}

dengan ini mengajukan izin tidak masuk kerja pada {{ tanggal_mulai }}{{#if tanggal_selesai}}
sampai dengan {{ tanggal_selesai }}{{/if}} karena {{ alasan }}.{{#if pengganti}} Selama saya tidak hadir,
pekerjaan saya akan dibantu oleh {{ pengganti }}.{{/if}}

Demikian surat izin ini saya sampaikan. Atas perhatian dan pengertian Bapak/Ibu,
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
            'divisi' => 'Keuangan',
            'alasan' => 'menghadiri pernikahan saudara kandung di luar kota',
            'tanggal_mulai' => '2026-11-23',
            'tanggal_selesai' => '2026-11-24',
            'pengganti' => 'Sari Wulandari',
        ];
    }
}
