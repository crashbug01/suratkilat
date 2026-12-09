<?php

declare(strict_types=1);

use App\Models\LetterType;
use App\Services\Letter\LetterRenderer;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Letters\SuratIzinSakit;
use Database\Seeders\Letters\SuratKuasa;
use Database\Seeders\LetterTypeSeeder;
use Smalot\PdfParser\Parser;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('menghasilkan PDF valid untuk data contoh setiap surat', function (string $class) {
    $slug = $class::definition()['slug'];

    $response = $this->post(route('letter.pdf', $slug), ['data' => $class::sample()]);
    $pdf = $response->getContent();

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="'.$slug.'.pdf"')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(substr($pdf, 0, 5))->toBe('%PDF-')
        ->and(str_contains(substr($pdf, -64), '%%EOF'))->toBeTrue()
        ->and(strlen($pdf))->toBeGreaterThan(1000);
})->with(LetterTypeSeeder::DEFINITIONS);

it('memuat nama penanda tangan di dalam isi PDF', function (string $class) {
    $definition = $class::definition();
    $letter = app(LetterRenderer::class)->render(
        $definition['field_schema'],
        $definition['body_template'],
        $definition['format_options'],
        $class::sample(),
    );

    $pdf = $this->post(route('letter.pdf', $definition['slug']), ['data' => $class::sample()])->getContent();
    $text = (string) preg_replace('/\s+/u', ' ', (new Parser)->parseContent($pdf)->getText());

    expect($text)->toContain($letter->signerName);
})->with(LetterTypeSeeder::DEFINITIONS)
    ->skip(! class_exists(Parser::class), 'Pasang dulu: composer require --dev smalot/pdfparser');

it('menolak isian tidak lengkap dan mengembalikan ke halaman surat dengan galat', function () {
    $sample = SuratIzinSakit::sample();
    unset($sample['nama']);

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => $sample])
        ->assertRedirect(route('letter.show', 'surat-izin-sakit'))
        ->assertSessionHasErrors('data.nama');
});

it('menolak tanggal selesai sebelum tanggal mulai', function () {
    $sample = ['tanggal_mulai' => '2026-11-20', 'tanggal_selesai' => '2026-11-19'] + SuratIzinSakit::sample();

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => $sample])
        ->assertSessionHasErrors('data.tanggal_selesai');
});

it('menolak pilihan di luar daftar dan nilai bukan teks', function () {
    $sample = ['surat_dokter' => 'mungkin', 'nama' => ['bukan', 'teks']] + SuratIzinSakit::sample();

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => $sample])
        ->assertSessionHasErrors(['data.surat_dokter', 'data.nama']);
});

it('menolak permintaan tanpa data atau dengan data bukan larik', function () {
    $this->post(route('letter.pdf', 'surat-izin-sakit'))->assertSessionHasErrors();
    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => 'teks'])->assertSessionHasErrors();
});

it('menolak NIK yang bukan 16 angka pada surat kuasa', function () {
    $sample = ['pemberi_nik' => '12345'] + SuratKuasa::sample();

    $this->post(route('letter.pdf', 'surat-kuasa'), ['data' => $sample])
        ->assertSessionHasErrors('data.pemberi_nik');
});

it('mengabaikan kunci di luar skema', function () {
    $sample = SuratIzinSakit::sample() + ['sisipan' => '{{ nama }}', '__proto__' => 'x'];

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => $sample])
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('mengembalikan 404 untuk surat yang tidak terbit atau tidak ada', function () {
    LetterType::where('slug', 'surat-izin-sakit')->update(['is_published' => false]);

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => []])->assertNotFound();
    $this->post('/surat-tidak-ada/pdf', ['data' => []])->assertNotFound();
});

it('hanya menerima metode POST untuk unduhan', function () {
    $this->get('/surat-izin-sakit/pdf')->assertStatus(405);
});

it('membatasi unduhan sepuluh kali per menit per IP dan menampilkan halaman ramah', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => []])->assertRedirect();
    }

    $this->post(route('letter.pdf', 'surat-izin-sakit'), ['data' => []])
        ->assertStatus(429)
        ->assertSee('Terlalu banyak permintaan');
});

it('menyertakan form POST, token CSRF, dan atribut name pada halaman surat', function () {
    $this->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('action="'.route('letter.pdf', 'surat-izin-sakit').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="data[nama]"', false)
        ->assertSee('name="data[tanggal_mulai]"', false)
        ->assertSee('name="data[surat_dokter]"', false)
        ->assertSee('Unduh PDF');
});

it('memulihkan isian dan menampilkan galat setelah server menolak unduhan', function () {
    $this->withSession(['_old_input' => ['data' => ['nama' => 'Rina Maharani']]])
        ->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('Rina Maharani')
        ->assertSee('Kota tempat surat dibuat wajib diisi.');
});

it('menampilkan pesan umum bila pembuatan PDF gagal', function () {
    $this->withSession(['pdf_error' => 'Surat belum dapat dibuat saat ini.'])
        ->get('/surat-izin-sakit')
        ->assertOk()
        ->assertSee('Surat belum dapat dibuat saat ini.');
});
