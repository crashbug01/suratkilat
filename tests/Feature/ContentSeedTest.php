<?php

declare(strict_types=1);

use App\Models\Faq;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;

it('menyimpan panduan, FAQ, dan data contoh untuk setiap surat', function () {
    $this->seed(DatabaseSeeder::class);

    foreach (LetterType::with('faqs')->get() as $type) {
        expect($type->guide_content)->toContain('### Kapan surat ini dipakai')
            ->and($type->faqs->count())->toBeGreaterThanOrEqual(4)
            ->and($type->format_options['example'])->toBeArray()->not->toBeEmpty();
    }
});

it('aman dijalankan berulang tanpa menggandakan FAQ', function () {
    $this->seed(DatabaseSeeder::class);
    $first = Faq::count();
    $this->seed(DatabaseSeeder::class);

    expect(Faq::count())->toBe($first)->and($first)->toBe(50);
});

it('menampilkan contoh, panduan, dan FAQ di halaman setiap surat', function (string $class) {
    $this->seed(DatabaseSeeder::class);
    $slug = $class::definition()['slug'];

    $this->get('/'.$slug)
        ->assertOk()
        ->assertSee('id="judul-contoh"', false)
        ->assertSee('id="judul-panduan"', false)
        ->assertSee('<h3>Kapan surat ini dipakai</h3>', false)
        ->assertSee('Pertanyaan yang sering diajukan')
        ->assertSee('<details', false);
})->with(LetterTypeSeeder::DEFINITIONS);

it('merender contoh dengan data fiktif memakai renderer yang sama', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSeeText('Contoh surat izin sakit')
        ->assertSeeText('Rina Maharani')
        ->assertSeeText('18 November 2026');
});

it('menautkan antarpanduan lewat tautan relatif yang valid', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/surat-permohonan-cuti')
        ->assertOk()
        ->assertSee('href="/surat-izin-tidak-masuk-kerja"', false);
});

it('menyaring HTML mentah dan tautan berbahaya dari panduan', function () {
    $this->seed(DatabaseSeeder::class);
    LetterType::where('slug', 'surat-izin-sakit')->update([
        'guide_content' => "### Uji\n\n<script>alert(1)</script>\n\n[klik](javascript:alert(1))\n\n<img src=x onerror=alert(1)>",
    ]);

    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('href="javascript:', false)
        ->assertDontSee('<img src=x', false);
});

it('menampilkan contoh hanya bila data contoh tersedia', function () {
    LetterType::factory()->create(['slug' => 'surat-tanpa-contoh', 'guide_content' => null, 'field_schema' => ['fields' => []]]);

    $this->get('/surat-tanpa-contoh')
        ->assertOk()
        ->assertDontSee('id="judul-contoh"', false)
        ->assertDontSee('id="judul-panduan"', false)
        ->assertDontSee('Pertanyaan yang sering diajukan');
});
