<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('mengirim header keamanan dasar pada setiap respons', function (string $path) {
    $response = $this->get($path);

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))->toContain('camera=()')
        ->and($response->headers->get('Permissions-Policy'))->toContain('microphone=()');
})->with(['/', '/surat-izin-sakit', '/tentang', '/kategori/surat-izin', '/sitemap.xml', '/tidak-ada']);

it('tidak mengirim CSP bila mode off', function () {
    config(['security.csp.mode' => 'off']);

    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('mengirim CSP Report-Only pada mode report-only', function () {
    config(['security.csp.mode' => 'report-only']);

    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->get('Content-Security-Policy-Report-Only'))->toContain("default-src 'self'")
        ->and($response->headers->get('Content-Security-Policy-Report-Only'))->toContain('report-uri /csp-report');
});

it('mengirim CSP yang ditegakkan pada mode enforce', function () {
    config(['security.csp.mode' => 'enforce']);

    $csp = $this->get('/')->headers->get('Content-Security-Policy');

    // style-src memang memakai 'unsafe-inline' (lihat CspPolicy); yang dilarang hanya pada script-src.
    preg_match('/(?:^|; )script-src ([^;]*)/', (string) $csp, $script);

    expect($csp)->toContain("script-src 'self'")
        ->and($csp)->toContain("object-src 'none'")
        ->and($csp)->toContain("frame-ancestors 'none'")
        ->and($script[1] ?? '')->not->toContain("'unsafe-inline'")
        ->and($csp)->not->toContain("script-src 'self' 'unsafe-eval'");
});

it('mengizinkan unsafe-eval hanya pada halaman surat yang memuat Livewire', function () {
    config(['security.csp.mode' => 'enforce']);

    $letter = $this->get('/surat-izin-sakit')->headers->get('Content-Security-Policy');
    $home = $this->get('/')->headers->get('Content-Security-Policy');
    $static = $this->get('/tentang')->headers->get('Content-Security-Policy');

    expect($letter)->toContain("script-src 'self' 'unsafe-eval'")
        ->and($home)->not->toContain('unsafe-eval')
        ->and($static)->not->toContain('unsafe-eval');
});

it('tidak membutuhkan unsafe-eval bila Livewire memakai build CSP-safe', function () {
    config(['security.csp.mode' => 'enforce', 'livewire.csp_safe' => true]);

    expect($this->get('/surat-izin-sakit')->headers->get('Content-Security-Policy'))->not->toContain('unsafe-eval');
});

it('menambahkan domain Google Tag hanya bila GA4 dikonfigurasi', function () {
    config(['security.csp.mode' => 'enforce']);
    expect($this->get('/')->headers->get('Content-Security-Policy'))->not->toContain('googletagmanager.com');

    config(['site.analytics.ga4' => 'G-ABC123XYZ9']);
    expect($this->get('/')->headers->get('Content-Security-Policy'))->toContain('https://www.googletagmanager.com');
});

it('menurunkan enforce menjadi Report-Only bila AdSense dikonfigurasi', function () {
    config(['security.csp.mode' => 'enforce', 'site.adsense.client' => 'ca-pub-1234567890123456']);

    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeTrue();
});

it('hanya mengirim HSTS di produksi pada koneksi HTTPS', function () {
    config(['security.hsts.enabled' => true, 'security.hsts.max_age' => 600]);

    // Bukan produksi: tidak ada HSTS walau HTTPS.
    expect($this->get('https://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();

    $this->app->detectEnvironment(fn () => 'production');

    // Produksi tetapi HTTP: tidak ada HSTS.
    expect($this->get('http://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();

    // Produksi dan HTTPS: ada, tanpa includeSubDomains dan tanpa preload secara bawaan.
    $hsts = $this->get('https://localhost/')->headers->get('Strict-Transport-Security');
    expect($hsts)->toBe('max-age=600');
});

it('menambahkan includeSubDomains hanya bila diminta dan tidak pernah preload', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config(['security.hsts.max_age' => 31536000, 'security.hsts.include_subdomains' => true]);

    $hsts = $this->get('https://localhost/')->headers->get('Strict-Transport-Security');

    expect($hsts)->toBe('max-age=31536000; includeSubDomains')
        ->and($hsts)->not->toContain('preload');
});

it('dapat mematikan HSTS lewat konfigurasi', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config(['security.hsts.enabled' => false]);

    expect($this->get('https://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('tidak membocorkan teknologi server lewat header X-Powered-By dari aplikasi', function () {
    expect($this->get('/')->headers->get('X-Powered-By'))->toBeNull();
});
