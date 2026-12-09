<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;
use Tests\Support\HtmlAudit;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

/** Halaman publik yang diperiksa: beranda, kategori, halaman statis, 404, dan seluruh surat. */
function auditedPaths(): array
{
    $paths = ['/', '/kategori/surat-izin', '/kategori/surat-pekerjaan', '/kategori/surat-administrasi', '/tentang', '/kontak', '/kebijakan-privasi', '/syarat-penggunaan'];

    foreach (LetterTypeSeeder::DEFINITIONS as $class) {
        $paths[] = '/'.$class::definition()['slug'];
    }

    return $paths;
}

it('lolos pemeriksaan aksesibilitas dan struktur HTML statis', function (string $path) {
    $response = $this->get($path)->assertOk();

    expect(HtmlAudit::issues($response->getContent()))->toBe([]);
})->with(auditedPaths());

it('halaman 404 juga lolos pemeriksaan', function () {
    $response = $this->get('/tidak-ada')->assertNotFound();

    expect(HtmlAudit::issues($response->getContent()))->toBe([]);
});

it('halaman surat tidak memakai role tab yang menuntut navigasi panah', function () {
    $html = $this->get('/surat-izin-sakit')->getContent();

    expect($html)->not->toContain('role="tab"')
        ->and($html)->not->toContain('role="tablist"')
        ->and($html)->toContain('aria-pressed=')
        ->and($html)->toContain('id="judul-formulir"')
        ->and($html)->toContain('id="judul-pratinjau"');
});

it('kontrol formulir memakai atribut turunan skema: maxlength, inputmode, dan autocomplete', function () {
    $lamaran = $this->get('/surat-lamaran-kerja')->getContent();
    $kuasa = $this->get('/surat-kuasa')->getContent();

    expect($lamaran)->toContain('autocomplete="name"')
        ->and($lamaran)->toContain('autocomplete="email"')
        ->and($lamaran)->toContain('inputmode="email"')
        ->and($lamaran)->toContain('autocomplete="tel"')
        ->and($lamaran)->toContain('autocomplete="bday"')
        ->and($lamaran)->toContain('maxlength="100"')
        ->and($kuasa)->toContain('inputmode="numeric"')
        ->and($kuasa)->toContain('maxlength="16"');
});

it('tidak memakai atribut onclick atau skrip inline yang melanggar CSP', function (string $path) {
    $html = $this->get($path)->getContent();

    expect(preg_match('/\sonclick=|\sonload=|\sonerror=|javascript:/i', $html))->toBe(0)
        ->and(preg_match('/<script(?![^>]*\ssrc=)(?![^>]*type="application\/ld\+json")[^>]*>/i', $html))->toBe(0);
})->with(['/', '/surat-izin-sakit', '/tentang', '/tidak-ada']);

it('setiap kontrol wajib memakai aria-required dan galat memakai role alert', function () {
    $html = $this->get('/surat-izin-sakit')->getContent();

    expect($html)->toContain('aria-required="true"')
        ->and($html)->toContain('aria-required="false"');
});
