<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\LetterType;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Hanya jenis surat yang terbit yang bisa dibuka lewat URL (PRD 10.5, UC-04 prasyarat).
        // Yang tidak terbit atau tidak ada menghasilkan 404.
        Route::bind('letterType', fn (string $slug): LetterType => LetterType::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail());

        // Pembatasan unduhan PDF (PRD 12): mencegah penyalahgunaan dan melindungi CPU server.
        // Di belakang Cloudflare/proxy, atur trusted proxies agar $request->ip() adalah IP pengunjung.
        RateLimiter::for('letter-pdf', fn (Request $request) => [
            Limit::perMinute(10)->by((string) $request->ip()),
            Limit::perHour(60)->by((string) $request->ip()),
        ]);
    }
}
