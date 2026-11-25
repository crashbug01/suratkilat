<?php

declare(strict_types=1);

use App\Services\Seo\RobotsTxt;

it('mengizinkan pengindeksan dan menautkan sitemap di produksi', function () {
    $text = (new RobotsTxt)->build(true, 'https://suratkilat.example/sitemap.xml');

    expect($text)->toContain("User-agent: *\nAllow: /")
        ->and($text)->toContain('Disallow: /livewire/')
        ->and($text)->toContain('Sitemap: https://suratkilat.example/sitemap.xml')
        ->and($text)->not->toContain("Disallow: /\n");
});

it('menutup seluruh situs di luar produksi', function () {
    $text = (new RobotsTxt)->build(false, 'https://staging.example/sitemap.xml');

    expect($text)->toBe("User-agent: *\nDisallow: /\n")
        ->and($text)->not->toContain('Sitemap');
});
