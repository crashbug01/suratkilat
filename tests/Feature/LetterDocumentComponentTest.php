<?php

declare(strict_types=1);

use App\Services\Letter\RenderedLetter;
use Illuminate\Support\Facades\Blade;

function documentLetter(array $override = []): RenderedLetter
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

it('menampilkan seluruh bagian surat', function () {
    $html = Blade::render('<x-letter-document :letter="$letter" />', ['letter' => documentLetter()]);

    expect($html)->toContain('Bandung, 18 November 2026')
        ->and($html)->toContain('Hal')
        ->and($html)->toContain('Izin sakit')
        ->and($html)->toContain('Yth. Kepala Sekolah')
        ->and($html)->toContain('Dengan hormat,')
        ->and($html)->toContain('Saya Rina Maharani.')
        ->and($html)->toContain('Hormat saya,');
});

it('meng-escape isian pengguna agar tidak menjadi HTML atau skrip', function () {
    $letter = documentLetter([
        'paragraphs' => ['Saya <script>alert(1)</script> hadir.'],
        'signerName' => '<img src=x onerror=alert(1)>',
    ]);

    $html = Blade::render('<x-letter-document :letter="$letter" />', ['letter' => $letter]);

    expect($html)->toContain('&lt;script&gt;')
        ->and($html)->not->toContain('<script>')
        ->and($html)->not->toContain('<img');
});

it('menyembunyikan baris nomor, lampiran, dan hal bila kosong', function () {
    $html = Blade::render('<x-letter-document :letter="$letter" />', ['letter' => documentLetter(['perihal' => null])]);

    expect($html)->not->toContain('Lampiran')
        ->and($html)->not->toContain('Nomor');
});
