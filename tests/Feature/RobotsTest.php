<?php

declare(strict_types=1);

it('menutup seluruh situs di luar produksi', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toBe("User-agent: *\nDisallow: /\n");
});

it('mengizinkan pengindeksan dan menautkan sitemap di produksi', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Allow: /')
        ->assertSee('Disallow: /livewire/')
        ->assertSee('Sitemap: '.route('sitemap'));
});
