<?php

declare(strict_types=1);

use App\Models\LetterType;
use App\Services\Letter\FieldSchemaBuilder;
use App\Services\Letter\LetterRenderer;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Letters\SuratIzinSakit;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Support\Facades\Validator;

it('menyimpan surat izin sakit yang terbit di kategori surat izin', function () {
    $this->seed(DatabaseSeeder::class);

    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();

    expect($type->is_published)->toBeTrue()
        ->and($type->category->slug)->toBe('surat-izin')
        ->and($type->field_schema['fields'])->not->toBeEmpty()
        ->and($type->format_options['show_perihal'])->toBeTrue();
});

it('aman dijalankan berulang tanpa menggandakan data', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(LetterType::count())->toBe(count(LetterTypeSeeder::DEFINITIONS));
});

it('memenuhi kontrak mesin template untuk setiap definisi surat', function (string $class) {
    $definition = $class::definition();
    $renderer = app(LetterRenderer::class);
    $builder = app(FieldSchemaBuilder::class);

    $undefined = $renderer->undefinedKeys($definition['field_schema'], $definition['body_template'], $definition['format_options']);

    $rules = $builder->rules($definition['field_schema'], 'data');
    $attributes = $builder->attributes($definition['field_schema'], 'data');

    expect($undefined)->toBe([])
        ->and(Validator::make(['data' => $class::sample()], $rules, [], $attributes)->passes())->toBeTrue();

    $letter = $renderer->render($definition['field_schema'], $definition['body_template'], $definition['format_options'], $class::sample());

    expect($letter->paragraphs)->not->toBeEmpty()
        ->and($letter->placeDate)->not->toBe('')
        ->and($letter->signerName)->not->toBe('')
        ->and($letter->toText())->not->toContain('{{');
})->with(LetterTypeSeeder::DEFINITIONS);

it('menolak isian surat izin sakit yang tidak valid', function () {
    $this->seed(DatabaseSeeder::class);
    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();
    $builder = app(FieldSchemaBuilder::class);

    $invalid = [
        'nama' => '',
        'tanggal_mulai' => '2026-11-20',
        'tanggal_selesai' => '2026-11-19',
        'surat_dokter' => 'mungkin',
    ];

    $validator = Validator::make(['data' => $invalid], $builder->rules($type->field_schema, 'data'));

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->keys())->toContain('data.nama', 'data.tanggal_selesai', 'data.surat_dokter', 'data.kota');
});

it('merender surat dari model LetterType', function () {
    $this->seed(DatabaseSeeder::class);
    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();
    $sample = SuratIzinSakit::sample();

    $letter = app(LetterRenderer::class)->renderFor($type, $sample);

    expect($letter->placeDate)->toBe('Bandung, 18 November 2026')
        ->and($letter->signerName)->toBe('Rina Maharani')
        ->and($letter->toText())->toContain('18 November 2026 sampai dengan 19 November 2026');
});
