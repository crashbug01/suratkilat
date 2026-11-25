<?php

declare(strict_types=1);

use App\Services\Letter\RenderedLetter;

function pdfLetter(array $override = []): RenderedLetter
{
    return new RenderedLetter(...($override + [
        'placeDate' => 'Bandung, 18 November 2026',
        'nomor' => null,
        'lampiran' => null,
        'perihal' => 'Izin sakit',
        'recipient' => ['Yth. Kepala Sekolah', 'di tempat'],
        'salutation' => 'Dengan hormat,',
        'paragraphs' => ['Saya Rina Maharani.'],
        'closing' => 'Hormat saya,',
        'signerName' => 'Rina Maharani',
    ]));
}

function pdfHtml(RenderedLetter $letter, string $font = 'Times'): string
{
    return view('pdf.letter', ['letter' => $letter, 'title' => 'Surat Uji', 'fontFamily' => $font])->render();
}

it('memakai ukuran margin surat resmi dan font yang dipilih', function () {
    $html = pdfHtml(pdfLetter(), 'DejaVu Serif');

    expect($html)->toContain('margin: 2.5cm 2.5cm 2.5cm 3cm')
        ->and($html)->toContain('font-family: "DejaVu Serif"')
        ->and($html)->toContain('<title>Surat Uji</title>');
});

it('meng-escape isian pengguna di template PDF', function () {
    $html = pdfHtml(pdfLetter([
        'paragraphs' => ['Saya <script>alert(1)</script> hadir.'],
        'signerName' => '<img src="http://contoh.test/x.png">',
        'recipient' => ['Yth. <b>Kepala</b>'],
    ]));

    expect($html)->toContain('&lt;script&gt;')
        ->and($html)->not->toContain('<script>')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toContain('<b>Kepala</b>');
});

it('menampilkan daftar Label: nilai sebagai tabel', function () {
    $html = pdfHtml(pdfLetter(['paragraphs' => ["Nama: Rina\nKelas: VII-B", 'Paragraf biasa.']]));

    expect($html)->toContain('class="kv"')
        ->and($html)->toContain('>Nama<')
        ->and($html)->toContain('>VII-B<')
        ->and($html)->toContain('Paragraf biasa.');
});

it('menampilkan judul, nomor, tanggal di bawah, dan dua penanda tangan', function () {
    $html = pdfHtml(pdfLetter([
        'title' => 'SURAT KUASA',
        'nomor' => '012/RT05/2026',
        'salutation' => '',
        'recipient' => [],
        'perihal' => null,
        'dateAtBottom' => true,
        'cosignerClosing' => 'Penerima Kuasa,',
        'cosignerName' => 'Andi Pratama',
    ]));

    expect($html)->toContain('SURAT KUASA')
        ->and($html)->toContain('Nomor: 012/RT05/2026')
        ->and($html)->toContain('Penerima Kuasa,')
        ->and($html)->toContain('Andi Pratama')
        ->and($html)->toContain('Rina Maharani')
        ->and(substr_count($html, 'Bandung, 18 November 2026'))->toBe(1);
});

it('menahan paragraf terakhir bersama tanda tangan agar tidak terpisah halaman', function () {
    $html = pdfHtml(pdfLetter());

    expect($html)->toContain('<div class="keep">')
        ->and(substr_count($html, '<div class="keep">'))->toBe(1)
        ->and(strpos($html, '<div class="keep">'))->toBeLessThan(strpos($html, 'table class="sign"'));
});
