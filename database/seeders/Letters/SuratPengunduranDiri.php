<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratPengunduranDiri implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-pekerjaan',
            'title' => 'Surat Pengunduran Diri',
            'slug' => 'surat-pengunduran-diri',
            'meta_title' => 'Contoh Surat Pengunduran Diri dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat pengunduran diri (resign) yang sopan dan sesuai format baku. Isi formulir singkat, lihat hasilnya langsung, lalu unduh PDF A4.',
            'intro' => 'Surat pengunduran diri disampaikan kepada atasan atau bagian SDM sebelum Anda berhenti bekerja. Isi formulir di bawah untuk menyusunnya dengan bahasa yang sopan dan jelas.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                ...Fields::recipient('Contoh: Bapak/Ibu Direktur', true, 'Nama perusahaan'),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Andi Pratama', autocomplete: 'name'),
                Fields::text('jabatan', 'Jabatan', true, 'Contoh: Staf Administrasi'),
                Fields::text('nomor_induk', 'NIP atau nomor induk karyawan', false, null, 'Boleh dikosongkan.', 30),
                Fields::date('tanggal_efektif', 'Tanggal efektif berhenti', true, null, 'Hari terakhir bekerja atau tanggal pengunduran diri berlaku.', 'after_or_equal:tanggal_surat'),
                Fields::text('alasan', 'Alasan pengunduran diri', false, 'Contoh: melanjutkan pendidikan', 'Boleh dikosongkan. Tulis dengan huruf kecil, melanjutkan kalimat "karena ...".', 150),
            ]],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => true,
                'perihal' => 'Pengunduran diri',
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

dengan ini mengajukan pengunduran diri dari jabatan saya di {{ tujuan_instansi }}, efektif terhitung
mulai {{ tanggal_efektif }}.{{#if alasan}} Pengunduran diri ini saya ajukan karena {{ alasan }}.{{/if}}

Saya mengucapkan terima kasih atas kesempatan, bimbingan, dan kerja sama yang telah diberikan selama
saya bekerja di {{ tujuan_instansi }}. Saya bersedia menyelesaikan tanggung jawab dan serah terima
pekerjaan sebelum tanggal efektif tersebut.

Demikian surat pengunduran diri ini saya sampaikan. Mohon maaf atas segala kekhilafan selama saya bekerja.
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
            'tujuan_jabatan' => 'Bapak/Ibu Direktur',
            'tujuan_instansi' => 'PT Maju Bersama Sejahtera',
            'nama' => 'Andi Pratama',
            'jabatan' => 'Staf Administrasi',
            'nomor_induk' => '2021-0457',
            'tanggal_efektif' => '2026-12-18',
            'alasan' => 'saya akan melanjutkan pendidikan ke jenjang berikutnya',
        ];
    }
}
