<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Isi robots.txt. Di luar produksi (lokal, staging) seluruh situs ditutup dari mesin pencari
 * agar salinan uji tidak terindeks.
 */
final class RobotsTxt
{
    public function build(bool $allowIndexing, string $sitemapUrl): string
    {
        if (! $allowIndexing) {
            return "User-agent: *\nDisallow: /\n";
        }

        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /livewire/',
            'Disallow: /ads/',
            '',
            'Sitemap: '.$sitemapUrl,
            '',
        ]);
    }
}
