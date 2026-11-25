<?php

declare(strict_types=1);

use App\Livewire\LetterGenerator;
use App\Models\LetterCategory;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;
use Livewire\Livewire;

/** Slug yang dipakai rute statis; surat tidak boleh memakainya (rute dinamis /{letterType} paling akhir). */
const RESERVED_SLUGS = ['kategori', 'tentang', 'kontak', 'kebijakan-privasi', 'syarat-penggunaan', 'livewire', 'up', 'panduan', 'sitemap', 'robots'];

it('mendefinisikan 10 surat MVP dengan slug unik dan aman', function () {
    $slugs = array_map(fn ($class) => $class::definition()['slug'], LetterTypeSeeder::DEFINITIONS);

    expect($slugs)->toHaveCount(10)
        ->and(array_unique($slugs))->toHaveCount(10)
        ->and(array_intersect($slugs, RESERVED_SLUGS))->toBe([]);

    foreach ($slugs as $slug) {
        expect(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug))->toBe(1);
    }
});

it('memenuhi syarat meta SEO dasar', function (string $class) {
    $definition = $class::definition();

    expect(mb_strlen($definition['meta_title']))->toBeLessThanOrEqual(65)
        ->and(mb_strlen($definition['meta_description']))->toBeBetween(100, 160)
        ->and($definition['intro'])->not->toBe('')
        ->and($definition['is_published'])->toBeTrue();
})->with(LetterTypeSeeder::DEFINITIONS);

it('menempatkan semua surat pada kategori yang ada dengan sebaran yang diharapkan', function () {
    $this->seed(DatabaseSeeder::class);

    $counts = LetterCategory::query()->withCount('letterTypes')->orderBy('sort_order')->pluck('letter_types_count', 'slug')->all();

    expect($counts)->toBe(['surat-izin' => 3, 'surat-pekerjaan' => 4, 'surat-administrasi' => 3])
        ->and(LetterType::published()->count())->toBe(10);
});

it('membuka halaman setiap surat dengan alat pembuat surat', function (string $class) {
    $this->seed(DatabaseSeeder::class);
    $definition = $class::definition();

    $this->get('/'.$definition['slug'])
        ->assertOk()
        ->assertSeeText($definition['title'])
        ->assertSee('<title>'.e($definition['meta_title']), false)
        ->assertSee('name="data[', false)
        ->assertSee('Unduh PDF');
})->with(LetterTypeSeeder::DEFINITIONS);

it('menampilkan pratinjau awal dengan penanda label untuk setiap surat', function (string $class) {
    $this->seed(DatabaseSeeder::class);
    $type = LetterType::where('slug', $class::definition()['slug'])->firstOrFail();

    Livewire::test(LetterGenerator::class, ['letterType' => $type])
        ->assertSee('[Nama')
        ->assertSet('data.kota', '');
})->with(LetterTypeSeeder::DEFINITIONS);
