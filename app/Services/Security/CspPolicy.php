<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * Pembuat header Content-Security-Policy (PRD 12, S6-03).
 *
 * Kebijakan dasar (tanpa pihak ketiga) sangat ketat: tidak ada skrip inline, tidak ada skrip dari luar
 * domain sendiri, tidak ada frame, objek, atau form ke luar. Tidak memakai nonce, sehingga halaman
 * tetap bisa di-cache (cache halaman penuh menyimpan HTML apa adanya).
 *
 * Tiga keadaan yang menambah izin:
 *  - $allowEval: halaman Livewire dengan build Alpine standar membutuhkan 'unsafe-eval'
 *    (ekspresi x-* dikompilasi dengan new Function). Bila livewire.csp_safe aktif, tidak diperlukan.
 *  - $ga4: domain Google Tag/Analytics sesuai dokumentasi resmi Google.
 *  - $adsense: Google TIDAK mendukung daftar domain untuk AdSense, hanya CSP strict berbasis nonce dengan
 *    'strict-dynamic'. Karena itu kebijakan yang dihasilkan tidak boleh di-enforce (isEnforceable() = false)
 *    dan hanya dikirim sebagai Report-Only. Penerapan CSP berbasis nonce disiapkan di Sprint 2.
 */
final class CspPolicy
{
    private const GA_SCRIPT = 'https://www.googletagmanager.com';

    private const GA_CONNECT = ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com'];

    private const GA_IMG = ['https://*.google-analytics.com', 'https://*.googletagmanager.com'];

    public function __construct(
        private readonly bool $allowEval = false,
        private readonly bool $ga4 = false,
        private readonly bool $adsense = false,
        private readonly bool $upgradeInsecureRequests = true,
        private readonly ?string $reportUri = null,
    ) {}

    /** False bila kebijakan ini tidak boleh di-enforce (hanya Report-Only). */
    public function isEnforceable(): bool
    {
        return ! $this->adsense;
    }

    /**
     * @return array<string, list<string>> direktif => daftar sumber (daftar kosong = direktif tanpa nilai)
     */
    public function directives(): array
    {
        $script = ["'self'"];
        if ($this->allowEval) {
            $script[] = "'unsafe-eval'";
        }
        if ($this->ga4) {
            $script[] = self::GA_SCRIPT;
        }

        $img = ["'self'", 'data:'];
        $connect = ["'self'"];
        if ($this->ga4) {
            array_push($img, ...self::GA_IMG);
            array_push($connect, ...self::GA_CONNECT);
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $script,
            // 'unsafe-inline' untuk gaya: Livewire menyisipkan <style>, Alpine memakai atribut style (x-show),
            // dan unit iklan memakai style="display:block". Risikonya jauh lebih kecil daripada skrip inline.
            'style-src' => ["'self'", "'unsafe-inline'"],
            'img-src' => $img,
            'font-src' => ["'self'"],
            'connect-src' => $connect,
            'frame-src' => ["'none'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        if ($this->upgradeInsecureRequests) {
            $directives['upgrade-insecure-requests'] = [];
        }
        if ($this->reportUri !== null && $this->reportUri !== '') {
            $directives['report-uri'] = [$this->reportUri];
        }

        return $directives;
    }

    public function toHeaderValue(): string
    {
        $parts = [];
        foreach ($this->directives() as $name => $sources) {
            $parts[] = $sources === [] ? $name : $name.' '.implode(' ', $sources);
        }

        return implode('; ', $parts);
    }
}
