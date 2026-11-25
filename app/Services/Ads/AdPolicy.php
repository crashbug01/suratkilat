<?php

declare(strict_types=1);

namespace App\Services\Ads;

/**
 * Menentukan apakah iklan boleh ditayangkan kepada pengunjung dari suatu negara.
 *
 * Untuk iklan AdSense kepada pengguna di Wilayah Ekonomi Eropa (EEA), Inggris, dan Swiss,
 * Google mewajibkan CMP bersertifikat yang terintegrasi dengan IAB TCF. Banner persetujuan
 * sederhana di situs ini BUKAN CMP bersertifikat, sehingga iklan tidak ditayangkan ke wilayah tersebut.
 * Negara yang tidak diketahui diperlakukan tidak layak (aman secara bawaan).
 *
 * Kode negara dibaca dari header CF-IPCountry (Cloudflare); lihat AdEligibilityController.
 * Verifikasi kebijakan Google terbaru sebelum mengajukan AdSense.
 */
final class AdPolicy
{
    /** Uni Eropa (27), Islandia, Liechtenstein, Norwegia (EEA), Inggris, dan Swiss. */
    public const RESTRICTED = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT',
        'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        'IS', 'LI', 'NO',
        'GB', 'CH',
    ];

    public function isEligibleCountry(?string $country): bool
    {
        $code = strtoupper(trim((string) $country));

        if (preg_match('/^[A-Z]{2}$/', $code) !== 1 || $code === 'XX') {
            return false;
        }

        return ! in_array($code, self::RESTRICTED, true);
    }
}
