<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratIzinSekolah implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-izin',
            'title' => 'Surat Izin Tidak Masuk Sekolah',
            'slug' => 'surat-izin-tidak-masuk-sekolah',
            'meta_title' => 'Contoh Surat Izin Tidak Masuk Sekolah dan Pembuatnya, Unduh PDF',
            'meta_description' => 'Buat surat izin tidak masuk sekolah dari orang tua atau wali karena sakit atau keperluan keluarga. Isi formulir, lihat hasilnya, lalu unduh PDF.',
            'intro' => 'Surat izin ini ditulis orang tua atau wali untuk memberitahukan pihak sekolah bahwa anak tidak dapat mengikuti pelajaran. Isi formulir di bawah, surat tersusun otomatis dengan format baku.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                ...Fields::recipient('Contoh: Bapak/Ibu Wali Kelas VII-B', false, 'Nama sekolah'),
                Fields::text('nama_wali', 'Nama orang tua atau wali', true, 'Contoh: Dewi Maharani'),
                Fields::text('nama_siswa', 'Nama siswa', true, 'Contoh: Rina Maharani'),
                Fields::text('kelas', 'Kelas', true, 'Contoh: VII-B', null, 30),
                Fields::select('alasan', 'Alasan tidak masuk', ['sakit' => 'Sakit', 'keperluan_keluarga' => 'Keperluan keluarga'], true, 'sakit'),
                Fields::text('keterangan', 'Keterangan tambahan', false, 'Contoh: demam dan flu', 'Boleh dikosongkan.'),
                Fields::date('tanggal_mulai', 'Tidak masuk mulai tanggal', true, 'today'),
                Fields::date('tanggal_selesai', 'Sampai dengan tanggal', false, null, 'Kosongkan bila hanya satu hari.', 'after_or_equal:tanggal_mulai'),
            ]],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => true,
                'perihal' => 'Izin tidak masuk sekolah',
                'recipient' => ['Yth. {{ tujuan_jabatan }}', '{{ tujuan_instansi }}', 'di tempat'],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama_wali }}',
            ],
            'body_template' => <<<'TPL'
Saya yang bertanda tangan di bawah ini, {{ nama_wali }}, orang tua/wali dari siswa:

Nama: {{ nama_siswa }}\
Kelas: {{ kelas }}

dengan ini memberitahukan bahwa anak saya tersebut tidak dapat mengikuti kegiatan belajar
pada {{ tanggal_mulai }}{{#if tanggal_selesai}} sampai dengan {{ tanggal_selesai }}{{/if}}
karena {{#if alasan == "sakit"}}sakit{{else}}ada keperluan keluarga{{/if}}{{#if keterangan}}
({{ keterangan }}){{/if}}.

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
            'kota' => 'Bandung',
            'tanggal_surat' => '2026-11-18',
            'tujuan_jabatan' => 'Bapak/Ibu Wali Kelas VII-B',
            'tujuan_instansi' => 'SMP Negeri 1 Bandung',
            'nama_wali' => 'Dewi Maharani',
            'nama_siswa' => 'Rina Maharani',
            'kelas' => 'VII-B',
            'alasan' => 'sakit',
            'keterangan' => 'demam dan flu',
            'tanggal_mulai' => '2026-11-18',
            'tanggal_selesai' => '2026-11-19',
        ];
    }
}
