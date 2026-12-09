<?php

declare(strict_types=1);

namespace Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Pemeriksa aksesibilitas dan struktur HTML statis (S6-01). Bukan pengganti uji dengan pembaca layar
 * atau axe di browser (lihat tests/e2e), tetapi menangkap kesalahan umum sejak tes unit/fitur:
 * heading melompat, label hilang, ID ganda, rujukan ARIA patah, dan sebagainya.
 */
final class HtmlAudit
{
    /**
     * @return list<string> daftar masalah; kosong berarti lolos
     */
    public static function issues(string $html): array
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $issues = [];

        $htmlElement = $xpath->query('//html')->item(0);
        if (! $htmlElement instanceof DOMElement || trim($htmlElement->getAttribute('lang')) === '') {
            $issues[] = 'Elemen <html> tidak punya atribut lang.';
        }

        $title = $xpath->query('//head/title')->item(0);
        if ($title === null || trim($title->textContent) === '') {
            $issues[] = 'Halaman tidak punya <title> yang terisi.';
        }

        $viewport = $xpath->query('//meta[@name="viewport"]')->item(0);
        if (! $viewport instanceof DOMElement) {
            $issues[] = 'Tidak ada meta viewport.';
        } elseif (preg_match('/user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/i', $viewport->getAttribute('content')) === 1) {
            $issues[] = 'Meta viewport melarang pembesaran (zoom).';
        }

        $h1Count = $xpath->query('//h1')->length;
        if ($h1Count !== 1) {
            $issues[] = "Harus tepat satu <h1>, ditemukan {$h1Count}.";
        }

        $previousLevel = 0;
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if ($previousLevel > 0 && $level > $previousLevel + 1) {
                $issues[] = "Heading melompat dari h{$previousLevel} ke h{$level}: \"".self::snippet($heading->textContent).'".';
            }
            $previousLevel = $level;
        }

        if ($xpath->query('//main')->length !== 1) {
            $issues[] = 'Harus tepat satu landmark <main>.';
        }

        $skip = $xpath->query('//a[@href="#konten"]')->item(0);
        if ($skip === null || $xpath->query('//*[@id="konten"]')->length !== 1) {
            $issues[] = 'Tautan "Lewati ke konten" tidak menunjuk ke elemen #konten yang ada.';
        }

        // ID unik
        $ids = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            /** @var DOMElement $element */
            $id = $element->getAttribute('id');
            if (isset($ids[$id])) {
                $issues[] = "ID ganda: {$id}.";
            }
            $ids[$id] = true;
        }

        // Rujukan ARIA harus menunjuk ID yang ada
        foreach (['aria-controls', 'aria-labelledby', 'aria-describedby'] as $attribute) {
            foreach ($xpath->query("//*[@{$attribute}]") as $element) {
                /** @var DOMElement $element */
                foreach (preg_split('/\s+/', trim($element->getAttribute($attribute))) ?: [] as $reference) {
                    if ($reference !== '' && ! isset($ids[$reference])) {
                        $issues[] = "{$attribute}=\"{$reference}\" menunjuk ID yang tidak ada.";
                    }
                }
            }
        }

        // Label untuk kontrol formulir
        foreach ($xpath->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button")]|//select|//textarea') as $control) {
            /** @var DOMElement $control */
            $id = $control->getAttribute('id');
            $labelled = $control->getAttribute('aria-label') !== ''
                || $control->getAttribute('aria-labelledby') !== ''
                || ($id !== '' && $xpath->query('//label[@for="'.$id.'"]')->length > 0);
            if (! $labelled) {
                $issues[] = 'Kontrol formulir tanpa label: <'.$control->nodeName.' name="'.$control->getAttribute('name').'">.';
            }
        }

        // Tombol dan tautan punya nama yang dapat diakses
        foreach ($xpath->query('//button') as $button) {
            /** @var DOMElement $button */
            if (trim($button->textContent) === '' && $button->getAttribute('aria-label') === '') {
                $issues[] = 'Tombol tanpa teks atau aria-label.';
            }
        }
        foreach ($xpath->query('//a') as $link) {
            /** @var DOMElement $link */
            if (! $link->hasAttribute('href')) {
                $issues[] = 'Tautan <a> tanpa href: "'.self::snippet($link->textContent).'".';
            }
            if (trim($link->textContent) === '' && $link->getAttribute('aria-label') === '') {
                $issues[] = 'Tautan tanpa teks atau aria-label: '.$link->getAttribute('href').'.';
            }
        }

        foreach ($xpath->query('//img[not(@alt)]') as $image) {
            $issues[] = 'Gambar tanpa atribut alt.';
        }

        foreach ($xpath->query('//*[@tabindex]') as $element) {
            /** @var DOMElement $element */
            if ((int) $element->getAttribute('tabindex') > 0) {
                $issues[] = 'tabindex positif mengacaukan urutan fokus.';
            }
        }

        // Beberapa <nav> wajib dibedakan dengan label
        $navs = $xpath->query('//nav');
        if ($navs->length > 1) {
            foreach ($navs as $nav) {
                /** @var DOMElement $nav */
                if ($nav->getAttribute('aria-label') === '' && $nav->getAttribute('aria-labelledby') === '') {
                    $issues[] = 'Ada lebih dari satu <nav>, tetapi salah satunya tanpa aria-label.';
                }
            }
        }

        return array_values(array_unique($issues));
    }

    private static function snippet(string $text): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/', ' ', $text)), 0, 60);
    }
}
