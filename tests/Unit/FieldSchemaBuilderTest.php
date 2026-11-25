<?php

declare(strict_types=1);

use App\Enums\FieldType;
use App\Services\Letter\Exceptions\InvalidFieldSchemaException;
use App\Services\Letter\FieldSchemaBuilder;

function sampleSchema(): array
{
    return [
        'fields' => [
            ['key' => 'nama', 'label' => 'Nama lengkap', 'type' => 'text', 'rules' => 'required|max:100', 'help' => 'Sesuai KTP'],
            ['key' => 'alamat', 'label' => 'Alamat', 'type' => 'textarea'],
            ['key' => 'tanggal_mulai', 'label' => 'Mulai', 'type' => 'date', 'rules' => 'required|date', 'default' => 'today'],
            ['key' => 'tanggal_selesai', 'label' => 'Selesai', 'type' => 'date', 'rules' => 'after_or_equal:tanggal_mulai'],
            ['key' => 'dokter', 'label' => 'Surat dokter', 'type' => 'select', 'rules' => ['required'], 'default' => 'tidak', 'options' => ['tidak' => 'Tidak ada', 'ya' => 'Ada']],
        ],
    ];
}

it('membangun definisi field yang sudah dinormalkan', function () {
    $fields = (new FieldSchemaBuilder)->fields(sampleSchema());

    expect($fields)->toHaveCount(5)
        ->and($fields[0]->key)->toBe('nama')
        ->and($fields[0]->type)->toBe(FieldType::Text)
        ->and($fields[0]->required)->toBeTrue()
        ->and($fields[0]->help)->toBe('Sesuai KTP')
        ->and($fields[1]->required)->toBeFalse()
        ->and($fields[4]->options)->toBe(['tidak' => 'Tidak ada', 'ya' => 'Ada']);
});

it('menyusun aturan validasi dengan urutan required, tipe, lalu aturan skema', function () {
    $rules = (new FieldSchemaBuilder)->rules(sampleSchema());

    expect($rules['nama'])->toBe(['required', 'string', 'max:100'])
        ->and($rules['alamat'])->toBe(['nullable', 'string', 'max:2000'])
        ->and($rules['tanggal_mulai'])->toBe(['required', 'date_format:Y-m-d', 'date'])
        ->and($rules['tanggal_selesai'])->toBe(['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'])
        ->and($rules['dokter'])->toBe(['required', 'in:tidak,ya']);
});

it('memasang batas panjang bawaan untuk teks satu baris', function () {
    $rules = (new FieldSchemaBuilder)->rules(['fields' => [
        ['key' => 'kota', 'label' => 'Kota', 'type' => 'text'],
    ]]);

    expect($rules['kota'])->toBe(['nullable', 'string', 'max:255']);
});

it('memberi awalan pada kunci aturan dan pada rujukan antarfield', function () {
    $builder = new FieldSchemaBuilder;
    $rules = $builder->rules(sampleSchema(), 'data');

    expect(array_keys($rules))->toBe(['data.nama', 'data.alamat', 'data.tanggal_mulai', 'data.tanggal_selesai', 'data.dokter'])
        ->and($rules['data.tanggal_selesai'])->toContain('after_or_equal:data.tanggal_mulai')
        ->and($rules['data.nama'])->toContain('max:100');
});

it('memetakan nama atribut ke label', function () {
    $attributes = (new FieldSchemaBuilder)->attributes(sampleSchema(), 'data');

    expect($attributes['data.nama'])->toBe('Nama lengkap')
        ->and($attributes['data.tanggal_mulai'])->toBe('Mulai');
});

it('menyiapkan nilai awal dan mengganti default today dengan tanggal hari ini', function () {
    $defaults = (new FieldSchemaBuilder)->defaults(sampleSchema(), new DateTimeImmutable('2026-11-18 10:00:00'));

    expect($defaults)->toBe([
        'nama' => '',
        'alamat' => '',
        'tanggal_mulai' => '2026-11-18',
        'tanggal_selesai' => '',
        'dokter' => 'tidak',
    ]);
});

it('menolak skema yang rusak', function (array $schema) {
    expect(fn () => (new FieldSchemaBuilder)->fields($schema))->toThrow(InvalidFieldSchemaException::class);
})->with([
    'tanpa daftar fields' => [[]],
    'field bukan objek' => [['fields' => ['nama']]],
    'key kosong' => [['fields' => [['label' => 'A', 'type' => 'text']]]],
    'key berhuruf besar' => [['fields' => [['key' => 'Nama', 'label' => 'A', 'type' => 'text']]]],
    'key diawali angka' => [['fields' => [['key' => '1nama', 'label' => 'A', 'type' => 'text']]]],
    'label kosong' => [['fields' => [['key' => 'nama', 'label' => ' ', 'type' => 'text']]]],
    'tipe tidak dikenal' => [['fields' => [['key' => 'nama', 'label' => 'A', 'type' => 'file']]]],
    'key dicadangkan' => [['fields' => [['key' => 'else', 'label' => 'A', 'type' => 'text']]]],
    'key kembar' => [['fields' => [
        ['key' => 'nama', 'label' => 'A', 'type' => 'text'],
        ['key' => 'nama', 'label' => 'B', 'type' => 'text'],
    ]]],
    'select tanpa options' => [['fields' => [['key' => 'p', 'label' => 'P', 'type' => 'select']]]],
    'nilai pilihan memuat koma' => [['fields' => [['key' => 'p', 'label' => 'P', 'type' => 'select', 'options' => ['a,b' => 'Satu']]]]],
    'rules bukan teks atau daftar' => [['fields' => [['key' => 'p', 'label' => 'P', 'type' => 'text', 'rules' => 5]]]],
]);
