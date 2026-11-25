<?php

declare(strict_types=1);

use App\Services\Letter\PdfFontSelector;
use App\Services\Letter\RenderedLetter;

function fontLetter(string $name): RenderedLetter
{
    return new RenderedLetter(
        placeDate: 'Bandung, 18 November 2026',
        nomor: null,
        lampiran: null,
        perihal: null,
        recipient: ['Yth. Kepala Sekolah'],
        salutation: 'Dengan hormat,',
        paragraphs: ['Saya '.$name.'.'],
        closing: 'Hormat saya,',
        signerName: $name,
    );
}

it('memakai font inti untuk teks Indonesia dan Latin-1', function () {
    $selector = new PdfFontSelector;

    expect($selector->fontFor(fontLetter('Rina Maharani')))->toBe(PdfFontSelector::CORE)
        ->and($selector->fontFor(fontLetter('José Müller')))->toBe(PdfFontSelector::CORE)
        ->and($selector->supportsCore('Dia berkata “halo” – sampai jumpa… 5 € ‘ok’'))->toBeTrue();
});

it('beralih ke font Unicode untuk karakter di luar Windows-1252', function () {
    $selector = new PdfFontSelector;

    expect($selector->fontFor(fontLetter('Ωmega')))->toBe(PdfFontSelector::UNICODE)
        ->and($selector->fontFor(fontLetter('محمد')))->toBe(PdfFontSelector::UNICODE)
        ->and($selector->fontFor(fontLetter('Rina 😀')))->toBe(PdfFontSelector::UNICODE)
        ->and($selector->supportsCore('ł'))->toBeFalse();
});

it('memeriksa seluruh bagian surat, termasuk penanda tangan kedua', function () {
    $letter = new RenderedLetter(
        placeDate: 'Bandung, 18 November 2026',
        nomor: null,
        lampiran: null,
        perihal: null,
        recipient: [],
        salutation: '',
        paragraphs: ['Isi biasa.'],
        closing: 'Pemberi Kuasa,',
        signerName: 'Rina',
        cosignerClosing: 'Penerima Kuasa,',
        cosignerName: 'Дмитрий',
    );

    expect((new PdfFontSelector)->fontFor($letter))->toBe(PdfFontSelector::UNICODE);
});
