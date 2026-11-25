<?php

declare(strict_types=1);

namespace App\Services\Letter;

/**
 * Hasil render: struktur surat baku dalam bentuk data. Pratinjau HTML, PDF, dan DOCX
 * (Rilis 2) membaca objek yang sama sehingga hasilnya konsisten (PRD 10.2).
 *
 * Semua teks di sini TIDAK di-escape. Escape dilakukan oleh lapisan tampilan
 * (Blade `{{ }}`) agar tidak terjadi escape ganda.
 */
final readonly class RenderedLetter
{
    /**
     * @param  list<string>  $recipient  baris alamat tujuan ("Yth. ...")
     * @param  list<string>  $paragraphs  paragraf isi surat
     * @param  string|null  $title  judul surat (mis. "SURAT KUASA"), tampil di tengah
     * @param  bool  $dateAtBottom  true: tempat-tanggal di atas tanda tangan (surat kuasa, pernyataan, keterangan)
     * @param  string|null  $cosignerClosing  salam penutup penanda tangan kedua (kiri), mis. "Penerima Kuasa,"
     * @param  string|null  $cosignerName  nama penanda tangan kedua
     */
    public function __construct(
        public string $placeDate,
        public ?string $nomor,
        public ?string $lampiran,
        public ?string $perihal,
        public array $recipient,
        public string $salutation,
        public array $paragraphs,
        public string $closing,
        public string $signerName,
        public ?string $title = null,
        public bool $dateAtBottom = false,
        public ?string $cosignerClosing = null,
        public ?string $cosignerName = null,
    ) {}

    /**
     * Mengenali paragraf berbentuk daftar "Label: nilai" (blok identitas). Syarat: minimal dua
     * baris dan setiap baris berbentuk "Label: nilai" dengan label berupa huruf, spasi, dan tanda
     * baca ringan (maks. 30 karakter). Mengembalikan null bila paragraf biasa.
     *
     * @return list<array{0: string, 1: string}>|null
     */
    public static function keyValueRows(string $paragraph): ?array
    {
        $lines = explode("\n", $paragraph);
        if (count($lines) < 2) {
            return null;
        }

        $rows = [];
        foreach ($lines as $line) {
            if (preg_match('/^(\p{L}[\p{L} ,.\/()-]{0,29}?)\s*:\s*(.*)$/u', $line, $m) !== 1) {
                return null;
            }
            $rows[] = [trim($m[1]), trim($m[2])];
        }

        return $rows;
    }

    /** Seluruh teks surat; dipakai untuk memilih font PDF. */
    public function allText(): string
    {
        return implode("\n", array_filter([
            $this->title,
            $this->placeDate,
            $this->nomor,
            $this->lampiran,
            $this->perihal,
            implode("\n", $this->recipient),
            $this->salutation,
            implode("\n", $this->paragraphs),
            $this->closing,
            $this->signerName,
            $this->cosignerClosing,
            $this->cosignerName,
        ], fn (?string $part) => $part !== null && $part !== ''));
    }

    /** Teks polos untuk tombol "Salin teks surat" (UC-07). */
    public function toText(): string
    {
        $blocks = [];

        if ($this->title !== null && $this->title !== '') {
            $blocks[] = $this->title;
        }

        if (! $this->dateAtBottom && $this->placeDate !== '') {
            $blocks[] = $this->placeDate;
        }

        $meta = [];
        $metaRows = ['Nomor' => $this->nomor, 'Lampiran' => $this->lampiran, 'Hal' => $this->perihal];
        foreach ($metaRows as $label => $value) {
            if ($value !== null && $value !== '') {
                $meta[] = "{$label}: {$value}";
            }
        }
        if ($meta !== []) {
            $blocks[] = implode("\n", $meta);
        }

        if ($this->recipient !== []) {
            $blocks[] = implode("\n", $this->recipient);
        }

        if ($this->salutation !== '') {
            $blocks[] = $this->salutation;
        }

        foreach ($this->paragraphs as $paragraph) {
            $rows = self::keyValueRows($paragraph);
            $blocks[] = $rows === null ? $paragraph : $this->alignRows($rows);
        }

        if ($this->dateAtBottom && $this->placeDate !== '') {
            $blocks[] = $this->placeDate;
        }

        if ($this->cosignerClosing !== null || $this->cosignerName !== null) {
            $blocks[] = $this->signature((string) $this->cosignerClosing, (string) $this->cosignerName);
        }
        $blocks[] = $this->signature($this->closing, $this->signerName);

        return implode("\n\n", array_filter($blocks, fn (string $block) => $block !== ''));
    }

    /** @param  list<array{0: string, 1: string}>  $rows */
    private function alignRows(array $rows): string
    {
        $width = max(array_map(fn (array $row) => mb_strlen($row[0]), $rows));

        return implode("\n", array_map(
            fn (array $row) => $row[0].str_repeat(' ', $width - mb_strlen($row[0])).' : '.$row[1],
            $rows,
        ));
    }

    private function signature(string $closing, string $name): string
    {
        $text = $closing;
        if ($name !== '') {
            $text .= "\n\n\n".$name;
        }

        return ltrim($text, "\n");
    }
}
