<?php

declare(strict_types=1);

namespace App\Services\Seo;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Membuat sitemap XML (FR-08). Hanya <loc> dan <lastmod>: Google mengabaikan
 * <changefreq> dan <priority>, dan <lastmod> hanya berguna bila akurat.
 */
final class SitemapBuilder
{
    /** Batas protokol sitemap per berkas. */
    public const MAX_URLS = 50000;

    /**
     * @param  list<array{loc: string, lastmod?: DateTimeInterface|string|null}>  $entries
     */
    public function build(array $entries): string
    {
        if (count($entries) > self::MAX_URLS) {
            throw new InvalidArgumentException('Sitemap melebihi '.self::MAX_URLS.' URL; pecah menjadi beberapa berkas dengan indeks sitemap.');
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entries as $entry) {
            $loc = $entry['loc'];
            if (preg_match('#^https?://#i', $loc) !== 1) {
                throw new InvalidArgumentException("URL sitemap harus absolut: {$loc}");
            }

            $xml .= "  <url>\n    <loc>".$this->escape($loc)."</loc>\n";

            $lastmod = $this->lastmod($entry['lastmod'] ?? null);
            if ($lastmod !== null) {
                $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            }

            $xml .= "  </url>\n";
        }

        return $xml."</urlset>\n";
    }

    private function lastmod(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable($value);

        return $date->format('Y-m-d');
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
