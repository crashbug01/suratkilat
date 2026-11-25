<?php

declare(strict_types=1);

namespace App\Services\Letter;

/**
 * Memilih font untuk PDF (FR-05: Times New Roman atau serupa).
 *
 * "Times" adalah font inti PDF (setara Times New Roman), ringan dan tanpa file font, tetapi
 * hanya memuat karakter Windows-1252 (cukup untuk bahasa Indonesia, nama Eropa, tanda kutip
 * melengkung, dan tanda hubung panjang). Bila isi surat memuat karakter di luar itu (mis. huruf
 * Yunani atau Arab dalam nama), dipakai "DejaVu Serif" yang ikut terpasang bersama DomPDF
 * agar teks tidak berubah menjadi tanda tanya.
 */
final class PdfFontSelector
{
    public const CORE = 'Times';

    public const UNICODE = 'DejaVu Serif';

    /** Rentang yang aman bagi font inti: ASCII cetak, Latin-1, serta tambahan Windows-1252. */
    private const CORE_CHARACTERS = '/^[\x{0009}\x{000A}\x{0020}-\x{007E}\x{00A0}-\x{00FF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}\x{2014}\x{2018}-\x{201A}\x{201C}-\x{201E}\x{2020}-\x{2022}\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}\x{2122}]*$/u';

    public function fontFor(RenderedLetter $letter): string
    {
        return $this->supportsCore($letter->allText()) ? self::CORE : self::UNICODE;
    }

    public function supportsCore(string $text): bool
    {
        return preg_match(self::CORE_CHARACTERS, $text) === 1;
    }
}
