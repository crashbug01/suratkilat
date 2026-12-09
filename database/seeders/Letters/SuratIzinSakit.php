<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

/**
 * Definisi surat izin sakit. Pola yang sama dipakai untuk sembilan surat lain di hari 4:
 * salin berkas ini, ganti isi definition() dan sample().
 */
final class SuratIzinSakit implements LetterDefinition
{
    /**
     * @return array<string, mixed> kolom letter_types, ditambah 'category' (slug) dan 'faqs' (opsional)
     */
    public static function definition(): array
    {
        return [
            'category' => 'surat-izin',
            'title' => 'Surat Izin Sakit',
            'slug' => 'surat-izin-sakit',
            'meta_title' => 'Contoh Surat Izin Sakit dan Pembuatnya, Unduh PDF Gratis',
            'meta_description' => 'Buat surat izin sakit untuk sekolah, kampus, atau kantor. Isi formulir singkat, lihat hasilnya langsung, lalu unduh sebagai PDF A4.',
            'intro' => 'Surat izin sakit dipakai untuk memberitahukan sekolah, kampus, atau kantor bahwa Anda tidak dapat hadir karena sakit. Isi formulir di bawah, surat akan tersusun otomatis dengan format baku.',
            'is_published' => true,
            'field_schema' => [
                'fields' => [
                    [
                        'key' => 'kota',
                        'label' => 'Kota tempat surat dibuat',
                        'type' => 'text',
                        'rules' => 'required|max:60',
                        'placeholder' => 'Contoh: Bandung',
                    ],
                    [
                        'key' => 'tanggal_surat',
                        'label' => 'Tanggal surat',
                        'type' => 'date',
                        'rules' => 'required',
                        'default' => 'today',
                    ],
                    [
                        'key' => 'tujuan_jabatan',
                        'label' => 'Ditujukan kepada',
                        'type' => 'text',
                        'rules' => 'required|max:100',
                        'placeholder' => 'Contoh: Bapak/Ibu Wali Kelas VII-B',
                        'help' => 'Tulis jabatan atau sebutan penerima, misalnya wali kelas, dosen pembimbing, atau atasan.',
                    ],
                    [
                        'key' => 'tujuan_instansi',
                        'label' => 'Nama sekolah, kampus, atau perusahaan',
                        'type' => 'text',
                        'rules' => 'max:100',
                        'placeholder' => 'Contoh: SMP Negeri 1 Bandung',
                    ],
                    [
                        'key' => 'nama',
                        'label' => 'Nama lengkap',
                        'type' => 'text',
                        'rules' => 'required|max:100',
                        'autocomplete' => 'name',
                        'placeholder' => 'Contoh: Rina Maharani',
                    ],
                    [
                        'key' => 'identitas',
                        'label' => 'Kelas, jabatan, atau NIM',
                        'type' => 'text',
                        'rules' => 'max:100',
                        'placeholder' => 'Contoh: siswa kelas VII-B',
                        'help' => 'Boleh dikosongkan.',
                    ],
                    [
                        'key' => 'penyakit',
                        'label' => 'Keluhan atau jenis sakit',
                        'type' => 'text',
                        'rules' => 'max:100',
                        'placeholder' => 'Contoh: demam dan flu',
                        'help' => 'Boleh dikosongkan bila tidak ingin menyebutkan.',
                    ],
                    [
                        'key' => 'tanggal_mulai',
                        'label' => 'Tidak hadir mulai tanggal',
                        'type' => 'date',
                        'rules' => 'required',
                        'default' => 'today',
                    ],
                    [
                        'key' => 'tanggal_selesai',
                        'label' => 'Sampai dengan tanggal',
                        'type' => 'date',
                        'rules' => 'after_or_equal:tanggal_mulai',
                        'help' => 'Kosongkan bila hanya satu hari.',
                    ],
                    [
                        'key' => 'surat_dokter',
                        'label' => 'Surat keterangan dokter',
                        'type' => 'select',
                        'rules' => 'required',
                        'default' => 'tidak',
                        'options' => [
                            'tidak' => 'Tidak ada',
                            'ya' => 'Ada, dilampirkan',
                        ],
                    ],
                ],
            ],
            'format_options' => [
                'has_letterhead' => false,
                'letterhead_default' => false,
                'show_nomor' => false,
                'show_lampiran' => false,
                'show_perihal' => true,
                'perihal' => 'Izin sakit',
                'recipient' => [
                    'Yth. {{ tujuan_jabatan }}',
                    '{{ tujuan_instansi }}',
                    'di tempat',
                ],
                'salutation' => 'Dengan hormat,',
                'closing' => 'Hormat saya,',
                'signer' => '{{ nama }}',
                'place_key' => 'kota',
                'date_key' => 'tanggal_surat',
            ],
            'body_template' => <<<'TPL'
Saya yang bertanda tangan di bawah ini, {{ nama }}{{#if identitas}}, {{ identitas }}{{/if}},
memberitahukan bahwa saya tidak dapat hadir karena sakit{{#if penyakit}} ({{ penyakit }}){{/if}}.

Sehubungan dengan hal tersebut, saya mohon izin tidak hadir pada {{ tanggal_mulai }}{{#if tanggal_selesai}}
sampai dengan {{ tanggal_selesai }}{{/if}}.{{#if surat_dokter == "ya"}} Surat keterangan dokter
saya lampirkan bersama surat ini.{{/if}}

Demikian surat izin ini saya sampaikan. Atas perhatian dan pengertian Bapak/Ibu,
saya ucapkan terima kasih.
TPL,
            'guide_content' => null, // Diisi di S5-03 (hari 5)
            'faqs' => [],            // Diisi di S5-03 (hari 5)
        ];
    }

    /**
     * Data contoh: dipakai tes, pratinjau awal, dan sprint review (10 surat menghasilkan PDF).
     *
     * @return array<string, string>
     */
    public static function sample(): array
    {
        return [
            'kota' => 'Bandung',
            'tanggal_surat' => '2026-11-18',
            'tujuan_jabatan' => 'Bapak/Ibu Wali Kelas VII-B',
            'tujuan_instansi' => 'SMP Negeri 1 Bandung',
            'nama' => 'Rina Maharani',
            'identitas' => 'siswa kelas VII-B',
            'penyakit' => 'demam dan flu',
            'tanggal_mulai' => '2026-11-18',
            'tanggal_selesai' => '2026-11-19',
            'surat_dokter' => 'ya',
        ];
    }
}
