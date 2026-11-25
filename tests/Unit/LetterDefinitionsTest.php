<?php

declare(strict_types=1);

use App\Services\Letter\FieldDefinition;
use App\Services\Letter\FieldSchemaBuilder;
use App\Services\Letter\LetterRenderer;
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

/** Daftar kelas definisi surat MVP (tanpa database). */
function letterDefinitionClasses(): array
{
    return [
        SuratIzinSekolah::class,
        SuratIzinKerja::class,
        SuratIzinSakit::class,
        SuratLamaranKerja::class,
        SuratPengunduranDiri::class,
        SuratKuasa::class,
        SuratPernyataan::class,
        SuratKeteranganDomisili::class,
        SuratPermohonanCuti::class,
        SuratPengajuanMagang::class,
    ];
}

function renderDefinition(string $class, array $data, bool $preview = false)
{
    $definition = $class::definition();

    return (new LetterRenderer)->render($definition['field_schema'], $definition['body_template'], $definition['format_options'], $data, $preview);
}

it('memiliki skema valid dan semua kunci template terdefinisi', function (string $class) {
    $definition = $class::definition();

    expect((new FieldSchemaBuilder)->fields($definition['field_schema']))->not->toBeEmpty()
        ->and((new LetterRenderer)->undefinedKeys($definition['field_schema'], $definition['body_template'], $definition['format_options']))->toBe([]);
})->with(letterDefinitionClasses());

it('memiliki data contoh yang hanya memakai kunci dari skema', function (string $class) {
    $keys = array_map(fn (FieldDefinition $f) => $f->key, (new FieldSchemaBuilder)->fields($class::definition()['field_schema']));

    expect(array_diff(array_keys($class::sample()), $keys))->toBe([]);
})->with(letterDefinitionClasses());

it('merender surat lengkap tanpa sisa sintaks template atau penanda label', function (string $class) {
    $letter = renderDefinition($class, $class::sample());
    $text = $letter->toText();

    expect($text)->not->toContain('{{')
        ->and($text)->not->toContain('}}')
        ->and($text)->not->toContain('[')
        ->and($letter->signerName)->not->toBe('')
        ->and($letter->placeDate)->not->toBe('')
        ->and($letter->paragraphs)->not->toBeEmpty();
})->with(letterDefinitionClasses());

it('merender surat dengan hanya field wajib tanpa spasi atau tanda baca yang rusak', function (string $class) {
    $fields = (new FieldSchemaBuilder)->fields($class::definition()['field_schema']);
    $required = [];
    foreach ($fields as $field) {
        if ($field->required && isset($class::sample()[$field->key])) {
            $required[$field->key] = $class::sample()[$field->key];
        }
    }

    $text = renderDefinition($class, $required)->toText();

    expect($text)->not->toContain('{{')
        ->and($text)->not->toContain('[')
        ->and(preg_match('/\S +[,.;]/u', $text))->toBe(0)
        ->and(preg_match('/\(\s|\s\)/u', $text))->toBe(0)
        ->and(preg_match('/[,.;]{2,}/u', str_replace('...', '', $text)))->toBe(0)
        ->and(preg_match('/(?<![:\n]) {2,}(?!:)/u', preg_replace('/^.* : .*$/mu', '', $text)))->toBe(0);
})->with(letterDefinitionClasses());

it('menampilkan penanda label pada pratinjau kosong untuk setiap surat', function (string $class) {
    $text = renderDefinition($class, [], true)->toText();

    expect($text)->toContain('[')
        ->and($text)->not->toContain('{{');
})->with(letterDefinitionClasses());
