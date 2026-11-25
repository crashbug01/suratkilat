<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;

it('menampilkan banner cookie versi informasi bila tidak ada iklan atau analitik', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="cookie-banner"', false)
        ->assertSee('Mengerti')
        ->assertDontSee('Terima')
        ->assertSee('data-adsense-client=""', false)
        ->assertSee('href="'.route('page.privacy').'"', false);
});

it('menyembunyikan banner secara bawaan sampai JavaScript memutuskan menampilkannya', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toMatch('/<div id="cookie-banner" hidden/');
});

it('menyediakan tombol Tolak dan Terima bila iklan dikonfigurasi', function () {
    config(['site.adsense.client' => 'ca-pub-1234567890123456']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Tolak')
        ->assertSee('Terima')
        ->assertSee('data-adsense-client="ca-pub-1234567890123456"', false)
        ->assertSee('data-eligibility-url="'.route('ads.eligibility').'"', false);
});

it('menyediakan tombol Tolak dan Terima bila analitik dikonfigurasi', function () {
    config(['site.analytics.ga4' => 'G-ABC123XYZ9']);

    $this->get('/')->assertOk()->assertSee('data-ga4="G-ABC123XYZ9"', false)->assertSee('Terima');
});

it('tidak menampilkan banner maupun tautan pengaturan bila dimatikan', function () {
    config(['site.cookie_banner' => false]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('id="cookie-banner"', false)
        ->assertDontSee('data-cookie-settings', false);
});

it('tidak memuat skrip iklan atau analitik langsung di HTML', function () {
    config(['site.adsense.client' => 'ca-pub-1234567890123456', 'site.analytics.ga4' => 'G-ABC123XYZ9']);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('googlesyndication.com', false)
        ->assertDontSee('googletagmanager.com', false);
});

it('tidak merender slot iklan bila iklan belum dikonfigurasi', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/surat-izin-sakit')->assertOk()->assertDontSee('data-ad-container', false);
});

it('merender slot iklan di bawah alat dan sebelum konten, dengan ruang tetap', function () {
    $this->seed(DatabaseSeeder::class);
    config(['site.adsense.client' => 'ca-pub-1234567890123456', 'site.adsense.slot_content' => '5551234567']);

    $html = $this->get('/surat-izin-sakit')->assertOk()->getContent();

    expect($html)->toContain('data-ad-slot-id="5551234567"')
        ->and($html)->toContain('min-h-[280px]')
        ->and(strpos($html, 'data-ad-container'))->toBeGreaterThan(strpos($html, 'id="panel-preview"'))
        ->and(strpos($html, 'data-ad-container'))->toBeLessThan(strpos($html, 'id="judul-contoh"'));
});

it('tidak merender slot iklan di beranda dan halaman statis', function () {
    config(['site.adsense.client' => 'ca-pub-1234567890123456', 'site.adsense.slot_content' => '5551234567']);

    $this->get('/')->assertOk()->assertDontSee('data-ad-container', false);
    $this->get('/tentang')->assertOk()->assertDontSee('data-ad-container', false);
});

it('hanya mengizinkan iklan untuk negara yang layak', function () {
    config(['site.adsense.client' => 'ca-pub-1234567890123456']);

    $this->withHeaders(['CF-IPCountry' => 'ID'])->getJson('/ads/eligibility')->assertOk()->assertExactJson(['eligible' => true]);
    $this->withHeaders(['CF-IPCountry' => 'DE'])->getJson('/ads/eligibility')->assertOk()->assertExactJson(['eligible' => false]);
    $this->withHeaders(['CF-IPCountry' => 'GB'])->getJson('/ads/eligibility')->assertOk()->assertExactJson(['eligible' => false]);
    $this->getJson('/ads/eligibility')->assertOk()->assertExactJson(['eligible' => false]);
});

it('tidak pernah menyatakan layak bila iklan tidak dikonfigurasi', function () {
    $this->withHeaders(['CF-IPCountry' => 'ID'])->getJson('/ads/eligibility')->assertExactJson(['eligible' => false]);
});

it('melarang penyimpanan cache pada jawaban kelayakan iklan', function () {
    config(['site.adsense.client' => 'ca-pub-1234567890123456']);

    $response = $this->withHeaders(['CF-IPCountry' => 'ID'])->getJson('/ads/eligibility');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Vary'))->toContain('CF-IPCountry');
});
