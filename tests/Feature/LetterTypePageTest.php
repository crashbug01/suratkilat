<?php

declare(strict_types=1);

use App\Livewire\LetterGenerator;
use App\Models\Faq;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('menampilkan halaman surat dengan judul, meta, dan alat pembuat surat', function () {
    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSeeText('Surat Izin Sakit')
        ->assertSee('<title>Contoh Surat Izin Sakit dan Pembuatnya', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.url('/surat-izin-sakit').'"', false)
        ->assertSeeLivewire(LetterGenerator::class);
});

it('menampilkan breadcrumb ke beranda dan kategori', function () {
    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('href="'.route('category.show', 'surat-izin').'"', false);
});

it('menampilkan FAQ bila ada', function () {
    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();
    Faq::create(['letter_type_id' => $type->id, 'question' => 'Apakah surat ini gratis?', 'answer' => 'Ya, gratis.', 'sort_order' => 1]);

    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('Pertanyaan yang sering diajukan')
        ->assertSee('Apakah surat ini gratis?');
});

it('tidak menampilkan bagian FAQ dan panduan bila kosong', function () {
    LetterType::factory()->create(['slug' => 'surat-uji-kosong', 'guide_content' => null, 'field_schema' => ['fields' => []]]);

    $this->get('/surat-uji-kosong')
        ->assertOk()
        ->assertDontSee('Pertanyaan yang sering diajukan')
        ->assertDontSee('Panduan menulis');
});

it('mengembalikan 404 untuk surat yang tidak terbit', function () {
    LetterType::factory()->unpublished()->create(['slug' => 'surat-rahasia']);

    $this->get('/surat-rahasia')->assertNotFound();
});

it('mengembalikan 404 untuk slug yang tidak ada', function () {
    $this->get('/surat-tidak-ada')->assertNotFound();
});

it('tidak menelan rute lain yang didaftarkan lebih awal', function () {
    $this->get('/')->assertOk();
    $this->get('/up')->assertOk();
    $this->get('/kategori/surat-izin')->assertOk();
});
