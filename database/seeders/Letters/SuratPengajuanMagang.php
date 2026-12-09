<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratPengajuanMagang implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-pekerjaan',
            'title' => 'Surat Pengajuan Magang atau PKL',
            'slug' => 'surat-pengajuan-magang',
            'meta_title' => 'Contoh Surat Pengajuan Magang dan PKL, Pembuat Surat Gratis',
            'meta_description' => 'Buat surat pengajuan magang atau praktik kerja lapangan (PKL) ke perusahaan. Isi data diri dan periode, lihat hasilnya, lalu unduh PDF A4.',
            'intro' => 'Surat pengajuan magang atau PKL ditujukan kepada perusahaan atau instansi yang ingin Anda tuju. Isi data diri, asal institusi, dan periode kegiatan, surat tersusun otomatis.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                Fields::text('tujuan_jabatan', 'Ditujukan kepada', true, 'Contoh: Bapak/Ibu Pimpinan'),
                Fields::text('tujuan_instansi', 'Nama perusahaan atau instansi', true),
                Fields::text('tujuan_kota', 'Kota perusahaan atau instansi', true, 'Contoh: Jakarta', null, 60),
                Fields::select('program', 'Jenis kegiatan', ['magang' => 'Magang', 'pkl' => 'Praktik Kerja Lapangan (PKL)'], true, 'magang'),
                Fields::text('bidang', 'Bidang atau divisi yang diminati', false, 'Contoh: pemasaran digital', 'Boleh dikosongkan. Tulis dengan huruf kecil.'),
                Fields::date('periode_mulai', 'Periode mulai', true),
                Fields::date('periode_selesai', 'Periode selesai', true, null, null, 'after:periode_mulai'),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Rina Maharani', autocomplete: 'name'),
                Fields::text('nomor_induk', 'NIM atau NIS', true, 'Contoh: 2210123456', null, 30),
                Fields::text('program_studi', 'Program studi atau jurusan', true, 'Contoh: Manajemen', null, 80),
                Fields::text('institusi', 'Asal kampus atau sekolah', true, 'Contoh: Universitas Padjadjaran'),
                Fields::text('telepon', 'Nomor telepon', true, 'Contoh: 081234567890', null, 20, autocomplete: 'tel'),
                Fields::text('email', 'Email', true, 'Contoh: rina@example.com', null, 100, 'email', autocomplete: 'email'),
                Fields::text('lampiran', 'Lampiran', false, 'Contoh: 1 (satu) berkas', 'Tampil pada baris "Lampiran". Boleh dikosongkan.', 60),
            ]],
            'format_options' => [
                'has_letterhead' => true,
                'letterhead_default' => true,
                'show_nomor' => false,
                'show_lampiran' => true,
                'show_perihal' => true,
                'lampiran' => '{{ lampiran }}',
                'perihal' => 'Permohonan {{#if program == "pkl"}}praktik kerja lapangan{{else}}magang{{/if}}',
                'recipient' => ['Yth. {{ tujuan_jabatan }}', '{{ tujuan_instansi }}', 'di {{ tujuan_kota }}'],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama }}',
            ],
            'body_template' => <<<'TPL'
Saya yang bertanda tangan di bawah ini:

Nama: {{ nama }}\
NIM/NIS: {{ nomor_induk }}\
Program studi: {{ program_studi }}\
Asal institusi: {{ institusi }}\
Nomor telepon: {{ telepon }}\
Email: {{ email }}

bermaksud mengajukan permohonan {{#if program == "pkl"}}praktik kerja lapangan (PKL){{else}}magang{{/if}}
di {{ tujuan_instansi }}{{#if bidang}} pada bidang {{ bidang }}{{/if}} selama periode {{ periode_mulai }}
sampai dengan {{ periode_selesai }}.

Kegiatan ini bertujuan menambah pengetahuan dan pengalaman kerja nyata yang sejalan dengan bidang
studi saya. Besar harapan saya agar permohonan ini dapat dikabulkan.

Demikian surat permohonan ini saya sampaikan. Atas perhatian dan kesempatan yang Bapak/Ibu berikan,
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
            'tujuan_jabatan' => 'Bapak/Ibu Pimpinan',
            'tujuan_instansi' => 'PT Cipta Karya Digital',
            'tujuan_kota' => 'Jakarta',
            'program' => 'magang',
            'bidang' => 'pemasaran digital',
            'periode_mulai' => '2027-01-11',
            'periode_selesai' => '2027-04-09',
            'nama' => 'Rina Maharani',
            'nomor_induk' => '2210123456',
            'program_studi' => 'Manajemen',
            'institusi' => 'Universitas Padjadjaran',
            'telepon' => '081234567890',
            'email' => 'rina.maharani@example.com',
            'lampiran' => '2 (dua) berkas',
        ];
    }
}
