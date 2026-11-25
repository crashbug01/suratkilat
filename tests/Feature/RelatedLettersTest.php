<?php

declare(strict_types=1);

use App\Models\LetterCategory;
use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;

it('menampilkan surat terkait dari kategori yang sama lebih dulu lalu kategori lain', function () {
    $this->seed(DatabaseSeeder::class);
    $type = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail();

    $related = $type->relatedLetters();

    expect($related)->toHaveCount(4)
        ->and($related->pluck('slug')->contains('surat-izin-sakit'))->toBeFalse()
        ->and($related->take(2)->pluck('category_id')->unique()->all())->toBe([$type->category_id])
        ->and($related->pluck('slug')->unique())->toHaveCount(4);

    $response = $this->get('/surat-izin-sakit')->assertOk()->assertSee('Surat lain yang mungkin Anda perlukan');
    foreach ($related as $item) {
        $response->assertSee('href="'.route('letter.show', $item).'"', false);
    }
});

it('menghasilkan urutan yang stabil', function () {
    $this->seed(DatabaseSeeder::class);
    $type = LetterType::where('slug', 'surat-kuasa')->firstOrFail();

    expect($type->relatedLetters()->pluck('slug')->all())->toBe($type->relatedLetters()->pluck('slug')->all());
});

it('tidak menyertakan surat yang tidak terbit', function () {
    $this->seed(DatabaseSeeder::class);
    LetterType::where('slug', 'surat-izin-tidak-masuk-kerja')->update(['is_published' => false]);

    $slugs = LetterType::where('slug', 'surat-izin-sakit')->firstOrFail()->relatedLetters()->pluck('slug');

    expect($slugs->contains('surat-izin-tidak-masuk-kerja'))->toBeFalse();
});

it('melengkapi dari kategori lain bila kategori sendiri hanya punya sedikit surat', function () {
    $sepi = LetterCategory::factory()->create();
    $sendiri = LetterType::factory()->for($sepi, 'category')->create(['slug' => 'surat-sendiri']);
    LetterType::factory()->count(5)->create();

    $related = $sendiri->relatedLetters(3);

    expect($related)->toHaveCount(3)
        ->and($related->pluck('slug')->contains('surat-sendiri'))->toBeFalse();
});

it('tidak menampilkan bagian surat terkait bila tidak ada surat lain', function () {
    LetterType::factory()->create(['slug' => 'satu-satunya', 'field_schema' => ['fields' => []]]);

    $this->get('/satu-satunya')->assertOk()->assertDontSee('Surat lain yang mungkin Anda perlukan');
});
