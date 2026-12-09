<?php

declare(strict_types=1);
use Database\Seeders\Letters\SuratIzinKerja;
use Database\Seeders\Letters\SuratIzinSakit;
use Database\Seeders\Letters\SuratIzinSekolah;
use Database\Seeders\Letters\SuratKeteranganDomisili;
use Database\Seeders\Letters\SuratKuasa;
use Database\Seeders\Letters\SuratLamaranKerja;
use Database\Seeders\Letters\SuratPengajuanMagang;
use Database\Seeders\Letters\SuratPengunduranDiri;
use Database\Seeders\Letters\SuratPermohonanCuti;
use Database\Seeders\Letters\SuratPernyataan;

/** Slug seluruh surat MVP dari kelas definisinya (tanpa database). */
function contentSlugs(): array
{
    $classes = [
        SuratIzinSekolah::class,
        SuratIzinKerja::class,
        SuratIzinSakit::class,
        SuratLamaranKerja::class,
        SuratPengunduranDiri::class,
        SuratKuasa::class,
        SuratPernyataan::class,
        SuratKeteranganDomisili::class,
        SuratPermohonanCuti::class,
        SuratPengajuanMagang::class,
    ];

    return array_map(fn ($class) => $class::definition()['slug'], $classes);
}

function letterContent(string $slug): array
{
    return require dirname(__DIR__, 2).'/database/content/letters/'.$slug.'.php';
}

it('memiliki berkas konten untuk setiap surat', function (string $slug) {
    expect(is_file(dirname(__DIR__, 2).'/database/content/letters/'.$slug.'.php'))->toBeTrue();
})->with(contentSlugs());

it('memiliki panduan dengan empat bagian wajib dan panjang yang memadai', function (string $slug) {
    $guide = letterContent($slug)['guide'];

    expect($guide)->toContain('### Kapan surat ini dipakai')
        ->and($guide)->toContain('### Cara menulis surat ini')
        ->and($guide)->toContain('### Tips dan kesalahan umum')
        ->and($guide)->toContain('### Yang perlu disiapkan sebelum mengisi formulir')
        ->and(str_word_count($guide))->toBeGreaterThan(279)
        ->and($guide)->not->toContain('TODO')
        ->and($guide)->not->toContain('{{')
        ->and($guide)->not->toContain('<');
})->with(contentSlugs());

it('hanya memakai heading level tiga di dalam panduan', function (string $slug) {
    $guide = letterContent($slug)['guide'];

    expect(preg_match('/^#{1,2} /m', $guide))->toBe(0)
        ->and(preg_match('/^#{4,} /m', $guide))->toBe(0);
})->with(contentSlugs());

it('memiliki empat sampai delapan FAQ yang lengkap', function (string $slug) {
    $faqs = letterContent($slug)['faqs'];

    expect(count($faqs))->toBeGreaterThan(3)
        ->and(count($faqs))->toBeLessThan(9);

    foreach ($faqs as $faq) {
        expect(str_ends_with($faq['question'], '?'))->toBeTrue()
            ->and(str_word_count($faq['answer']))->toBeGreaterThan(9)
            ->and($faq['answer'])->not->toContain('TODO')
            ->and($faq['answer'])->not->toContain('<');
    }
})->with(contentSlugs());

it('hanya menautkan ke halaman surat yang ada', function (string $slug) {
    $slugs = contentSlugs();
    preg_match_all('/\]\(\/([^)\s]+)\)/', letterContent($slug)['guide'], $matches);

    // Panduan tanpa tautan internal sah; asersi ini mencegah tes dianggap "risky" tanpa mengubah aturannya.
    expect($matches[1])->toBeArray();

    foreach ($matches[1] as $target) {
        expect(in_array($target, $slugs, true))->toBeTrue()
            ->and($target)->not->toBe($slug);
    }
})->with(contentSlugs());

it('tidak menggandakan pertanyaan FAQ antarsurat agar konten tiap halaman unik', function () {
    $questions = [];
    foreach (contentSlugs() as $slug) {
        foreach (letterContent($slug)['faqs'] as $faq) {
            $questions[] = mb_strtolower($faq['question']);
        }
    }

    expect(array_unique($questions))->toHaveCount(count($questions));
});

it('tidak menggandakan panduan antarsurat', function () {
    $guides = array_map(fn ($slug) => md5(letterContent($slug)['guide']), contentSlugs());

    expect(array_unique($guides))->toHaveCount(10);
});

it('memuat penafian hukum pada surat yang berisiko hukum', function (string $slug) {
    $text = letterContent($slug)['guide'].json_encode(letterContent($slug)['faqs']);

    expect($text)->toContain('bukan nasihat hukum');
})->with(['surat-kuasa', 'surat-pernyataan']);
