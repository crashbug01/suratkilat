<?php

declare(strict_types=1);

use App\Models\LetterCategory;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function sitemapUrls(string $xml): array
{
    $parsed = simplexml_load_string($xml);

    return array_map(fn ($node) => (string) $node->loc, iterator_to_array($parsed->url, false));
}

it('menyajikan sitemap XML yang valid', function () {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and(simplexml_load_string($response->getContent()))->not->toBeFalse();
});

it('memuat beranda, kategori, seluruh surat terbit, dan halaman statis', function () {
    $urls = sitemapUrls($this->get('/sitemap.xml')->getContent());

    expect($urls)->toContain(route('home'))
        ->and($urls)->toContain(route('category.show', 'surat-izin'), route('category.show', 'surat-pekerjaan'), route('category.show', 'surat-administrasi'))
        ->and($urls)->toContain(route('page.tentang'), route('page.kontak'), route('page.privacy'), route('page.terms'))
        ->and($urls)->toHaveCount(1 + 3 + 10 + 4);

    foreach (LetterTypeSeeder::DEFINITIONS as $class) {
        expect($urls)->toContain(route('letter.show', $class::definition()['slug']));
    }
});

it('tidak memuat surat yang tidak terbit dan kategori tanpa surat terbit', function () {
    LetterType::where('slug', 'surat-kuasa')->update(['is_published' => false]);
    LetterCategory::factory()->create(['slug' => 'kategori-kosong']);

    $urls = sitemapUrls($this->get('/sitemap.xml')->getContent());

    expect($urls)->not->toContain(route('letter.show', 'surat-kuasa'))
        ->and($urls)->not->toContain(route('category.show', 'kategori-kosong'))
        ->and($urls)->toHaveCount(1 + 3 + 9 + 4);
});

it('mengisi lastmod hanya untuk halaman yang datanya akurat', function () {
    $parsed = simplexml_load_string($this->get('/sitemap.xml')->getContent());
    $byLoc = [];
    foreach ($parsed->url as $node) {
        $byLoc[(string) $node->loc] = $node;
    }

    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();

    expect((string) $byLoc[route('letter.show', 'surat-izin-sakit')]->lastmod)->toBe($type->updated_at->format('Y-m-d'))
        ->and(isset($byLoc[route('page.tentang')]->lastmod))->toBeFalse();
});
