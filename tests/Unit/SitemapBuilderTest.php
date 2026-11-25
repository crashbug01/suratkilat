<?php

declare(strict_types=1);

use App\Services\Seo\SitemapBuilder;

it('menghasilkan XML sitemap yang valid', function () {
    $xml = (new SitemapBuilder)->build([
        ['loc' => 'https://suratkilat.example/', 'lastmod' => '2026-11-19 09:30:00'],
        ['loc' => 'https://suratkilat.example/surat-izin-sakit', 'lastmod' => new DateTimeImmutable('2026-11-18')],
        ['loc' => 'https://suratkilat.example/tentang'],
    ]);

    $parsed = simplexml_load_string($xml);

    expect($parsed)->not->toBeFalse()
        ->and($parsed->getName())->toBe('urlset')
        ->and(count($parsed->url))->toBe(3)
        ->and((string) $parsed->url[0]->loc)->toBe('https://suratkilat.example/')
        ->and((string) $parsed->url[0]->lastmod)->toBe('2026-11-19')
        ->and((string) $parsed->url[1]->lastmod)->toBe('2026-11-18')
        ->and(isset($parsed->url[2]->lastmod))->toBeFalse()
        ->and($xml)->toContain('xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"')
        ->and(str_starts_with($xml, '<?xml version="1.0" encoding="UTF-8"?>'))->toBeTrue();
});

it('meng-escape karakter khusus XML pada URL', function () {
    $xml = (new SitemapBuilder)->build([['loc' => 'https://suratkilat.example/cari?a=1&b=<2>&c="3"']]);

    expect($xml)->toContain('a=1&amp;b=&lt;2&gt;&amp;c=&quot;3&quot;')
        ->and(simplexml_load_string($xml))->not->toBeFalse();
});

it('menghasilkan urlset kosong yang tetap valid', function () {
    $parsed = simplexml_load_string((new SitemapBuilder)->build([]));

    expect($parsed)->not->toBeFalse()
        ->and(count($parsed->url))->toBe(0);
});

it('menolak URL yang bukan absolut', function () {
    expect(fn () => (new SitemapBuilder)->build([['loc' => '/surat-izin-sakit']]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => (new SitemapBuilder)->build([['loc' => 'javascript:alert(1)']]))->toThrow(InvalidArgumentException::class);
});

it('menolak lebih dari 50.000 URL', function () {
    $entries = array_fill(0, SitemapBuilder::MAX_URLS + 1, ['loc' => 'https://suratkilat.example/']);

    expect(fn () => (new SitemapBuilder)->build($entries))->toThrow(InvalidArgumentException::class);
});
