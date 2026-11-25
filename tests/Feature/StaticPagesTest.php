<?php

declare(strict_types=1);

dataset('halaman-statis', [
    'tentang' => ['/tentang', 'Tentang'],
    'kontak' => ['/kontak', 'Kontak'],
    'kebijakan privasi' => ['/kebijakan-privasi', 'Kebijakan Privasi'],
    'syarat penggunaan' => ['/syarat-penggunaan', 'Syarat Penggunaan'],
]);

it('membuka halaman statis dengan judul, canonical, dan satu H1', function (string $path, string $heading) {
    $html = $this->get($path)
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url($path).'"', false)
        ->assertSee('<meta name="description"', false)
        ->assertSeeText($heading)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
})->with('halaman-statis');

it('menampilkan email kontak dari konfigurasi', function () {
    config(['site.contact_email' => 'uji@contoh.test']);

    $this->get('/kontak')->assertOk()->assertSee('mailto:uji@contoh.test', false);
    $this->get('/kebijakan-privasi')->assertOk()->assertSee('mailto:uji@contoh.test', false);
    $this->get('/syarat-penggunaan')->assertOk()->assertSee('mailto:uji@contoh.test', false);
});

it('menyatakan isian surat tidak disimpan dan mengutip masa simpan log dari konfigurasi', function () {
    config(['site.log_retention_days' => 14, 'site.legal_updated' => '1 Januari 2027']);

    $this->get('/kebijakan-privasi')
        ->assertOk()
        ->assertSeeText('tidak disimpan')
        ->assertSeeText('sekitar 14 hari')
        ->assertSeeText('Terakhir diperbarui: 1 Januari 2027')
        ->assertSeeText('persetujuan');
});

it('menyebut penafian bukan nasihat hukum pada syarat penggunaan dan footer', function () {
    $this->get('/syarat-penggunaan')->assertOk()->assertSeeText('bukan nasihat hukum');
    $this->get('/')->assertOk()->assertSeeText('bukan nasihat hukum');
});

it('menampilkan nama pengelola hanya bila diisi', function () {
    $this->get('/tentang')->assertOk()->assertDontSeeText('dikelola oleh');

    config(['site.owner' => 'Budi Santoso']);

    $this->get('/tentang')->assertOk()->assertSeeText('dikelola oleh Budi Santoso');
});

it('menautkan semua halaman statis dan pengaturan cookie dari footer', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('page.tentang').'"', false)
        ->assertSee('href="'.route('page.kontak').'"', false)
        ->assertSee('href="'.route('page.privacy').'"', false)
        ->assertSee('href="'.route('page.terms').'"', false)
        ->assertSee('data-cookie-settings', false);
});
