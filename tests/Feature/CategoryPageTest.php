<?php

declare(strict_types=1);

use App\Models\LetterCategory;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;

it('menampilkan surat terbit dalam kategori', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/kategori/surat-izin')
        ->assertOk()
        ->assertSeeText('Surat Izin')
        ->assertSeeText('Surat Izin Sakit')
        ->assertSee('href="'.route('letter.show', 'surat-izin-sakit').'"', false);
});

it('menyembunyikan surat yang tidak terbit', function () {
    $category = LetterCategory::factory()->create(['slug' => 'surat-uji']);
    LetterType::factory()->for($category, 'category')->create(['title' => 'Surat Terbit', 'slug' => 'surat-terbit']);
    LetterType::factory()->for($category, 'category')->unpublished()->create(['title' => 'Surat Draf', 'slug' => 'surat-draf']);

    $this->get('/kategori/surat-uji')
        ->assertOk()
        ->assertSee('Surat Terbit')
        ->assertDontSee('Surat Draf');
});

it('menampilkan pesan bila kategori belum punya surat', function () {
    LetterCategory::factory()->create(['slug' => 'surat-kosong']);

    $this->get('/kategori/surat-kosong')
        ->assertOk()
        ->assertSee('Belum ada surat di kategori ini');
});

it('mengembalikan 404 untuk kategori yang tidak ada', function () {
    $this->get('/kategori/tidak-ada')->assertNotFound();
});
