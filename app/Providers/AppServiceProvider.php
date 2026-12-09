<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Faq;
use App\Models\LetterCategory;
use App\Models\LetterType;
use App\Services\Performance\PageCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        // Setiap jeda ketikan memicu satu permintaan Livewire (debounce 400 ms, sekitar 150 per menit saat mengetik
        // terus-menerus). Batas ini longgar untuk pemakaian normal tetapi menghentikan otomatisasi.
        RateLimiter::for('livewire', fn (Request $request) => [
            Limit::perMinute(300)->by((string) $request->ip()),
            Limit::perHour(6000)->by((string) $request->ip()),
        ]);

        // Pasang pembatas laju pada endpoint pembaruan Livewire. Bila method ini berubah di versi Livewire
        // yang Anda pakai, rujuk dokumentasi "Customizing the update endpoint" dan pertahankan middleware web dan throttle.
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)
            ->middleware(['web', 'throttle:livewire']));

        // Konten berubah: ganti versi cache agar halaman, sitemap, footer, dan panduan yang tersimpan tidak basi.
        // Catatan: pembaruan massal ($query->update([...])) tidak memicu event model; jalankan `php artisan pages:flush`.
        foreach ([LetterType::class, LetterCategory::class, Faq::class] as $model) {
            $model::saved(fn () => app(PageCache::class)->flush());
            $model::deleted(fn () => app(PageCache::class)->flush());
        }

        RateLimiter::for('letter-pdf', fn (Request $request) => [
            Limit::perMinute(10)->by((string) $request->ip()),
            Limit::perHour(60)->by((string) $request->ip()),
        ]);
    }
}
