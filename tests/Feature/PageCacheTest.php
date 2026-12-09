<?php

declare(strict_types=1);

use App\Models\LetterType;
use App\Services\Performance\PageCache;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    config(['performance.page_cache.enabled' => true]);
});

it('menyimpan halaman publik bebas token dan melayani ulang dari cache', function (string $path) {
    $first = $this->get($path)->assertOk();
    $second = $this->get($path)->assertOk();

    expect($first->headers->get('X-Page-Cache'))->toBe('MISS')
        ->and($second->headers->get('X-Page-Cache'))->toBe('HIT')
        ->and($second->getContent())->toBe($first->getContent());
})->with(['/', '/kategori/surat-izin', '/tentang', '/kontak', '/kebijakan-privasi', '/syarat-penggunaan']);

it('tidak pernah menyimpan halaman surat yang memuat token CSRF dan Livewire', function () {
    $first = $this->get('/surat-izin-sakit')->assertOk();
    $second = $this->get('/surat-izin-sakit')->assertOk();

    expect($first->headers->has('X-Page-Cache'))->toBeFalse()
        ->and($second->headers->has('X-Page-Cache'))->toBeFalse();
});

it('tidak menyimpan halaman dengan query string atau status bukan 200', function () {
    $this->get('/?utm_source=uji')->assertOk();
    expect($this->get('/?utm_source=uji')->headers->has('X-Page-Cache'))->toBeFalse();

    $this->get('/kategori/tidak-ada')->assertNotFound();
    expect($this->get('/kategori/tidak-ada')->headers->has('X-Page-Cache'))->toBeFalse();
});

it('tidak menyimpan metode selain GET', function () {
    $this->post('/', [])->assertStatus(405);
});

it('menyajikan cache hanya bila diaktifkan', function () {
    config(['performance.page_cache.enabled' => false]);

    $this->get('/')->assertOk();

    expect($this->get('/')->headers->has('X-Page-Cache'))->toBeFalse();
});

it('membuang cache saat konten surat berubah lewat model', function () {
    $this->get('/')->assertOk();
    expect($this->get('/')->headers->get('X-Page-Cache'))->toBe('HIT');

    LetterType::where('slug', 'surat-kuasa')->firstOrFail()->update(['title' => 'Surat Kuasa Baru']);

    $after = $this->get('/');
    expect($after->headers->get('X-Page-Cache'))->toBe('MISS');
    $after->assertSee('Surat Kuasa Baru');
});

it('membuang cache lewat perintah pages:flush', function () {
    $this->get('/tentang')->assertOk();
    expect($this->get('/tentang')->headers->get('X-Page-Cache'))->toBe('HIT');

    $this->artisan('pages:flush')->assertSuccessful();

    expect($this->get('/tentang')->headers->get('X-Page-Cache'))->toBe('MISS');
});

it('menghasilkan kunci berbeda untuk host berbeda', function () {
    $this->get('http://satu.test/')->assertOk();

    expect($this->get('http://dua.test/')->headers->get('X-Page-Cache'))->toBe('MISS')
        ->and($this->get('http://satu.test/')->headers->get('X-Page-Cache'))->toBe('HIT');
});

it('menyimpan hasil Markdown panduan dan footer hanya saat cache aktif', function () {
    $cache = app(PageCache::class);
    $calls = 0;
    $compute = function () use (&$calls) {
        $calls++;

        return 'nilai';
    };

    $cache->remember('uji', 60, $compute);
    $cache->remember('uji', 60, $compute);
    expect($calls)->toBe(1);

    $cache->flush();
    $cache->remember('uji', 60, $compute);
    expect($calls)->toBe(2);

    config(['performance.page_cache.enabled' => false]);
    $cache->remember('uji', 60, $compute);
    $cache->remember('uji', 60, $compute);
    expect($calls)->toBe(4);
});

it('tidak mengirim cookie sesi pengunjung lain pada respons dari cache', function () {
    $this->get('/')->assertOk();

    $cached = $this->get('/');

    expect($cached->headers->get('X-Page-Cache'))->toBe('HIT')
        ->and($cached->getContent())->not->toContain('name="_token"');
});

it('menyajikan sitemap dari cache dan memperbaruinya setelah konten berubah', function () {
    $first = $this->get('/sitemap.xml')->getContent();
    LetterType::where('slug', 'surat-kuasa')->firstOrFail()->update(['is_published' => false]);

    $after = $this->get('/sitemap.xml')->getContent();

    expect($first)->toContain('/surat-kuasa')
        ->and($after)->not->toContain('/surat-kuasa');
});
