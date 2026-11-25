<?php

declare(strict_types=1);

namespace App\Services\Letter;

use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Membuat PDF A4 dari RenderedLetter dengan DomPDF (FR-05, UC-06).
 *
 * PDF dihasilkan di memori dan dikembalikan sebagai string; tidak ada isian pengguna yang
 * ditulis ke disk atau database. Pemuatan sumber daya eksternal dan PHP di dalam template
 * dimatikan, sehingga isian pengguna tidak bisa dipakai untuk menarik berkas atau URL.
 */
final class PdfExporter
{
    public function __construct(
        private readonly PdfFontSelector $fonts = new PdfFontSelector,
    ) {}

    /**
     * @param  string  $title  judul dokumen PDF (judul jenis surat, bukan isian pengguna)
     * @return string biner PDF
     */
    public function render(RenderedLetter $letter, string $title): string
    {
        return Pdf::loadView('pdf.letter', [
            'letter' => $letter,
            'title' => $title,
            'fontFamily' => $this->fonts->fontFor($letter),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => PdfFontSelector::CORE,
            ])
            ->output();
    }
}
