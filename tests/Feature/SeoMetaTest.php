<?php

declare(strict_types=1);

use App\Models\Faq;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

/** Ambil seluruh blok JSON-LD dari HTML sebagai larik. */
function jsonLdBlocks(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_map(fn (string $json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $matches[1]);
}

it('memuat meta dasar, Open Graph, dan Twitter Card pada halaman surat', function () {
    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/surat-izin-sakit').'"', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('<meta property="og:description"', false)
        ->assertSee('<meta property="og:locale" content="id_ID"', false)
        ->assertSee('<meta property="og:url" content="'.url('/surat-izin-sakit').'"', false)
        ->assertSee('<meta name="twitter:card" content="summary"', false)
        ->assertDontSee('<meta name="robots"', false);
});

it('memasang data terstruktur BreadcrumbList, WebApplication, dan FAQPage pada halaman surat', function () {
    $blocks = jsonLdBlocks($this->get('/surat-izin-sakit')->getContent());
    $byType = collect($blocks)->keyBy('@type');

    expect($byType->keys()->all())->toContain('BreadcrumbList', 'WebApplication', 'FAQPage')
        ->and($byType['BreadcrumbList']['itemListElement'])->toHaveCount(3)
        ->and($byType['BreadcrumbList']['itemListElement'][0]['item'])->toBe(route('home'))
        ->and($byType['BreadcrumbList']['itemListElement'][1]['item'])->toBe(route('category.show', 'surat-izin'))
        ->and($byType['WebApplication']['url'])->toBe(route('letter.show', 'surat-izin-sakit'))
        ->and($byType['FAQPage']['mainEntity'])->toHaveCount(5);
});

it('tidak memasang FAQPage bila surat belum punya FAQ', function () {
    LetterType::factory()->create(['slug' => 'surat-uji', 'field_schema' => ['fields' => []]]);

    $types = collect(jsonLdBlocks($this->get('/surat-uji')->getContent()))->pluck('@type')->all();

    expect($types)->toContain('BreadcrumbList')
        ->and($types)->not->toContain('FAQPage');
});

it('memasang WebSite pada beranda dan BreadcrumbList pada kategori', function () {
    $home = collect(jsonLdBlocks($this->get('/')->getContent()))->pluck('@type')->all();
    $category = collect(jsonLdBlocks($this->get('/kategori/surat-izin')->getContent()))->pluck('@type')->all();

    expect($home)->toBe(['WebSite'])
        ->and($category)->toBe(['BreadcrumbList']);
});

it('tidak membiarkan isi FAQ menutup tag script JSON-LD', function () {
    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();
    Faq::create(['letter_type_id' => $type->id, 'question' => 'Uji keamanan?', 'answer' => 'Jawab </script><script>alert(1)</script> selesai.', 'sort_order' => 99]);

    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertDontSee('</script><script>alert(1)</script>', false);
});

it('memberi judul dan deskripsi unik pada setiap halaman surat', function () {
    $titles = [];
    $descriptions = [];

    foreach (LetterTypeSeeder::DEFINITIONS as $class) {
        $html = $this->get('/'.$class::definition()['slug'])->assertOk()->getContent();

        preg_match('#<title>(.*?)</title>#s', $html, $title);
        preg_match('#<meta name="description" content="(.*?)">#s', $html, $description);
        $titles[] = $title[1];
        $descriptions[] = $description[1];

        expect(substr_count($html, '<h1'))->toBe(1);
    }

    expect(array_unique($titles))->toHaveCount(10)
        ->and(array_unique($descriptions))->toHaveCount(10);
});

it('memberi noindex pada halaman 404', function () {
    $this->get('/surat-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('<meta name="robots" content="noindex, nofollow"', false)
        ->assertSee('Halaman tidak ditemukan');
});
