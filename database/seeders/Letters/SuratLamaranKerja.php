<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratLamaranKerja implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-pekerjaan',
            'title' => 'Surat Lamaran Kerja',
            'slug' => 'surat-lamaran-kerja',
            'meta_title' => 'Contoh Surat Lamaran Kerja dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat lamaran kerja rapi dengan format baku: data diri, posisi yang dilamar, dan lampiran. Isi formulir, lihat hasilnya, lalu unduh PDF.',
            'intro' => 'Surat lamaran kerja adalah pengantar yang menyertai CV Anda. Isi data berikut, dan surat akan tersusun dengan format yang lazim dipakai di Indonesia.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                Fields::text('tujuan_jabatan', 'Ditujukan kepada', true, 'Contoh: Bapak/Ibu Manajer HRD'),
                Fields::text('tujuan_instansi', 'Nama perusahaan', true),
                Fields::text('tujuan_kota', 'Kota perusahaan', true, 'Contoh: Jakarta', null, 60),
                Fields::text('posisi', 'Posisi yang dilamar', true, 'Contoh: Staf Pemasaran'),
                Fields::text('sumber', 'Sumber informasi lowongan', false, 'Contoh: situs karier perusahaan', 'Boleh dikosongkan.'),
                Fields::text('nama', 'Nama lengkap', true, 'Contoh: Rina Maharani', autocomplete: 'name'),
                Fields::text('tempat_lahir', 'Tempat lahir', true, 'Contoh: Bandung', null, 60),
                Fields::date('tanggal_lahir', 'Tanggal lahir', true, autocomplete: 'bday'),
                Fields::text('pendidikan', 'Pendidikan terakhir', true, 'Contoh: S1 Manajemen, Universitas Padjadjaran'),
                Fields::text('alamat', 'Alamat', true, 'Contoh: Jl. Mawar No. 3, Bandung', null, 150, autocomplete: 'street-address'),
                Fields::text('telepon', 'Nomor telepon', true, 'Contoh: 081234567890', null, 20, autocomplete: 'tel'),
                Fields::text('email', 'Email', true, 'Contoh: rina@example.com', null, 100, 'email', autocomplete: 'email'),
                Fields::textarea('keahlian', 'Pengalaman atau keahlian singkat', false, 'Contoh: Saya berpengalaman satu tahun sebagai staf pemasaran digital.', 'Satu atau dua kalimat. Boleh dikosongkan.', 400),
                Fields::textarea('dokumen', 'Dokumen yang dilampirkan', false, "1. Daftar riwayat hidup\n2. Fotokopi ijazah", 'Tulis satu dokumen per baris. Boleh dikosongkan.', 500),
                Fields::text('lampiran', 'Jumlah lampiran', false, 'Contoh: 1 (satu) berkas', 'Tampil pada baris "Lampiran". Boleh dikosongkan.', 60),
            ]],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => true,
                'show_perihal' => true,
                'lampiran' => '{{ lampiran }}',
                'perihal' => 'Lamaran pekerjaan',
                'recipient' => ['Yth. {{ tujuan_jabatan }}', '{{ tujuan_instansi }}', 'di {{ tujuan_kota }}'],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama }}',
            ],
            'body_template' => <<<'TPL'
Sehubungan dengan adanya lowongan pekerjaan{{#if sumber}} yang saya ketahui dari {{ sumber }}{{/if}},
saya yang bertanda tangan di bawah ini bermaksud mengajukan lamaran untuk posisi {{ posisi }}
di {{ tujuan_instansi }}.

Berikut data diri saya:

Nama: {{ nama }}\
Tempat, tanggal lahir: {{ tempat_lahir }}, {{ tanggal_lahir }}\
Pendidikan terakhir: {{ pendidikan }}\
Alamat: {{ alamat }}\
Nomor telepon: {{ telepon }}\
Email: {{ email }}

{{#if keahlian}}{{ keahlian }}

{{/if}}{{#if dokumen}}Sebagai bahan pertimbangan, bersama surat ini saya lampirkan:\
{{ dokumen }}

{{/if}}Demikian surat lamaran ini saya buat dengan sebenarnya. Besar harapan saya untuk dapat diberi
kesempatan mengikuti wawancara. Atas perhatian Bapak/Ibu, saya ucapkan terima kasih.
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
            'tujuan_jabatan' => 'Bapak/Ibu Manajer HRD',
            'tujuan_instansi' => 'PT Cipta Karya Digital',
            'tujuan_kota' => 'Jakarta',
            'posisi' => 'Staf Pemasaran Digital',
            'sumber' => 'situs karier perusahaan',
            'nama' => 'Rina Maharani',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2000-05-17',
            'pendidikan' => 'S1 Manajemen, Universitas Padjadjaran',
            'alamat' => 'Jl. Mawar No. 3, Bandung',
            'telepon' => '081234567890',
            'email' => 'rina.maharani@example.com',
            'keahlian' => 'Saya berpengalaman satu tahun mengelola media sosial dan kampanye iklan digital untuk usaha kecil.',
            'dokumen' => "1. Daftar riwayat hidup\n2. Fotokopi ijazah dan transkrip nilai\n3. Pas foto terbaru",
            'lampiran' => '1 (satu) berkas',
        ];
    }
}
