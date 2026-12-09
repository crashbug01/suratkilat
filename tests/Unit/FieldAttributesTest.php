<?php

declare(strict_types=1);

use App\Services\Letter\Exceptions\InvalidFieldSchemaException;
use App\Services\Letter\FieldSchemaBuilder;
use Database\Seeders\Letters\SuratIzinKerja;
use Database\Seeders\Letters\SuratIzinSakit;
use Database\Seeders\Letters\SuratIzinSekolah;
use Database\Seeders\Letters\SuratKeteranganDomisili;
use Database\Seeders\Letters\SuratKuasa;
use Database\Seeders\Letters\SuratLamaranKerja;
use Database\Seeders\Letters\SuratPengajuanMagang;
use Database\Seeders\Letters\SuratPengunduranDiri;
use Database\Seeders\Letters\SuratPermohonanCuti;
use Database\Seeders\Letters\SuratPernyataan;

function attributeSchema(): array
{
    return ['fields' => [
        ['key' => 'nama', 'label' => 'Nama', 'type' => 'text', 'rules' => 'required|max:100', 'autocomplete' => 'name'],
        ['key' => 'kota', 'label' => 'Kota', 'type' => 'text'],
        ['key' => 'email', 'label' => 'Email', 'type' => 'text', 'rules' => 'required|max:100|email', 'autocomplete' => 'email'],
        ['key' => 'nik', 'label' => 'NIK', 'type' => 'text', 'rules' => 'required|max:16|digits:16'],
        ['key' => 'telepon', 'label' => 'Telepon', 'type' => 'text', 'autocomplete' => 'tel'],
        ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'textarea', 'rules' => 'max:500'],
        ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'autocomplete' => 'bday'],
        ['key' => 'pilihan', 'label' => 'Pilihan', 'type' => 'select', 'options' => ['a' => 'A']],
    ]];
}

function attributeFields(): array
{
    $fields = [];
    foreach ((new FieldSchemaBuilder)->fields(attributeSchema()) as $field) {
        $fields[$field->key] = $field;
    }

    return $fields;
}

it('menurunkan maxlength dari aturan max untuk teks dan textarea', function () {
    $fields = attributeFields();

    expect($fields['nama']->maxLength())->toBe(100)
        ->and($fields['catatan']->maxLength())->toBe(500)
        ->and($fields['kota']->maxLength())->toBe(255)
        ->and($fields['tanggal']->maxLength())->toBeNull()
        ->and($fields['pilihan']->maxLength())->toBeNull();
});

it('menurunkan inputmode untuk email, angka, dan telepon', function () {
    $fields = attributeFields();

    expect($fields['email']->inputMode())->toBe('email')
        ->and($fields['nik']->inputMode())->toBe('numeric')
        ->and($fields['telepon']->inputMode())->toBe('tel')
        ->and($fields['nama']->inputMode())->toBeNull()
        ->and($fields['tanggal']->inputMode())->toBeNull();
});

it('membaca atribut autocomplete dan memperlakukan yang kosong sebagai null', function () {
    $fields = attributeFields();

    expect($fields['nama']->autocomplete)->toBe('name')
        ->and($fields['tanggal']->autocomplete)->toBe('bday')
        ->and($fields['kota']->autocomplete)->toBeNull();
});

it('menolak token autocomplete yang tidak dikenal', function (mixed $token) {
    $schema = ['fields' => [['key' => 'nama', 'label' => 'Nama', 'type' => 'text', 'autocomplete' => $token]]];

    expect(fn () => (new FieldSchemaBuilder)->fields($schema))->toThrow(InvalidFieldSchemaException::class);
})->with(['sembarang', 'name email', 'NAME', '', 5, [['name']]]);

it('hanya memakai autocomplete pada data milik pengisi sendiri di seluruh definisi surat', function () {
    $classes = [
        SuratIzinSekolah::class, SuratIzinKerja::class,
        SuratIzinSakit::class, SuratLamaranKerja::class,
        SuratPengunduranDiri::class, SuratKuasa::class,
        SuratPernyataan::class, SuratKeteranganDomisili::class,
        SuratPermohonanCuti::class, SuratPengajuanMagang::class,
    ];

    $found = [];
    foreach ($classes as $class) {
        foreach ((new FieldSchemaBuilder)->fields($class::definition()['field_schema']) as $field) {
            if ($field->autocomplete !== null) {
                $found[$class::definition()['slug']][$field->key] = $field->autocomplete;
            }
        }
    }

    // Surat yang diisi untuk orang lain (izin sekolah oleh wali, kuasa, domisili oleh RT) tidak memakai autocomplete.
    expect(array_keys($found))->not->toContain('surat-izin-tidak-masuk-sekolah')
        ->and(array_keys($found))->not->toContain('surat-kuasa')
        ->and(array_keys($found))->not->toContain('surat-keterangan-domisili')
        ->and($found['surat-lamaran-kerja'])->toBe(['nama' => 'name', 'tanggal_lahir' => 'bday', 'alamat' => 'street-address', 'telepon' => 'tel', 'email' => 'email'])
        ->and($found['surat-izin-sakit'])->toBe(['nama' => 'name']);
});
