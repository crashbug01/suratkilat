<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

final class SuratKeteranganDomisili implements LetterDefinition
{
    public static function definition(): array
    {
        return [
            'category' => 'surat-administrasi',
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'meta_title' => 'Contoh Surat Keterangan Domisili RT/RW dan Pembuatnya, Unduh PDF',
            'meta_description' => 'Buat surat keterangan domisili atau pengantar RT/RW dengan format baku. Isi data warga dan pengurus, lihat hasilnya, lalu unduh PDF A4.',
            'intro' => 'Surat keterangan domisili diterbitkan pengurus RT/RW untuk menerangkan bahwa seorang warga bertempat tinggal di wilayahnya. Isi data pengurus dan warga, surat tersusun otomatis.',
            'is_published' => true,
            'field_schema' => ['fields' => [
                ...Fields::placeAndDate(),
                Fields::text('nomor', 'Nomor surat', false, 'Contoh: 012/RT05/XI/2026', 'Boleh dikosongkan.', 50),
                Fields::text('pejabat_nama', 'Nama Ketua RT', true, 'Contoh: Bambang Hartono'),
                Fields::text('rt', 'RT', true, 'Contoh: 05', null, 5),
                Fields::text('rw', 'RW', true, 'Contoh: 03', null, 5),
                Fields::text('kelurahan', 'Kelurahan atau desa', true, 'Contoh: Cihapit', null, 60),
                Fields::text('kecamatan', 'Kecamatan', true, 'Contoh: Bandung Wetan', null, 60),
                Fields::text('rw_nama', 'Nama Ketua RW', false, 'Contoh: Heru Santoso', 'Isi bila surat diketahui Ketua RW. Boleh dikosongkan.'),
                Fields::text('nama', 'Nama warga', true, 'Contoh: Rina Maharani'),
                Fields::nik('nik', 'NIK warga'),
                Fields::text('tempat_lahir', 'Tempat lahir', true, 'Contoh: Bandung', null, 60),
                Fields::date('tanggal_lahir', 'Tanggal lahir', true),
                Fields::select('jenis_kelamin', 'Jenis kelamin', ['laki_laki' => 'Laki-laki', 'perempuan' => 'Perempuan']),
                Fields::text('pekerjaan', 'Pekerjaan', false, null, 'Boleh dikosongkan.'),
                Fields::text('alamat', 'Alamat tempat tinggal', true, 'Contoh: Jl. Mawar No. 3', null, 150),
                Fields::text('lama_tinggal', 'Tinggal sejak', false, 'Contoh: tahun 2019', 'Boleh dikosongkan.', 60),
                Fields::text('keperluan', 'Keperluan surat', true, 'Contoh: melengkapi persyaratan pembukaan rekening bank', null, 150),
            ]],
            'format_options' => [
                'has_letterhead' => true,
                'letterhead_default' => true,
                'show_nomor' => true,
                'show_lampiran' => false,
                'show_perihal' => false,
                'nomor' => '{{ nomor }}',
                'title' => 'SURAT KETERANGAN DOMISILI',
                'salutation' => '',
                'date_position' => 'bottom',
                'cosigner_closing' => '{{#if rw_nama}}Mengetahui, Ketua RW {{ rw }},{{/if}}',
                'cosigner_name' => '{{ rw_nama }}',
                'closing' => 'Ketua RT {{ rt }} RW {{ rw }},',
                'signer' => '{{ pejabat_nama }}',
            ],
            'body_template' => <<<'TPL'
Yang bertanda tangan di bawah ini, {{ pejabat_nama }}, selaku Ketua RT {{ rt }} RW {{ rw }},
Kelurahan {{ kelurahan }}, Kecamatan {{ kecamatan }}, {{ kota }}, menerangkan bahwa:

Nama: {{ nama }}\
NIK: {{ nik }}\
Tempat, tanggal lahir: {{ tempat_lahir }}, {{ tanggal_lahir }}\
Jenis kelamin: {{ jenis_kelamin }}{{#if pekerjaan}}\
Pekerjaan: {{ pekerjaan }}{{/if}}\
Alamat: {{ alamat }}

Orang tersebut benar berdomisili di alamat tersebut di atas{{#if lama_tinggal}} sejak {{ lama_tinggal }}{{/if}}
dan merupakan warga RT {{ rt }} RW {{ rw }} di wilayah kami.

Surat keterangan ini dibuat untuk keperluan {{ keperluan }}. Demikian surat keterangan ini dibuat
agar dapat dipergunakan sebagaimana mestinya.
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
            'nomor' => '012/RT05/XI/2026',
            'pejabat_nama' => 'Bambang Hartono',
            'rt' => '05',
            'rw' => '03',
            'kelurahan' => 'Cihapit',
            'kecamatan' => 'Bandung Wetan',
            'rw_nama' => 'Heru Santoso',
            'nama' => 'Rina Maharani',
            'nik' => '1234567890123456',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2000-05-05',
            'jenis_kelamin' => 'perempuan',
            'pekerjaan' => 'Karyawan swasta',
            'alamat' => 'Jl. Mawar No. 3',
            'lama_tinggal' => 'tahun 2019',
            'keperluan' => 'melengkapi persyaratan pembukaan rekening bank',
        ];
    }
}
