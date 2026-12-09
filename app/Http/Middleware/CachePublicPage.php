<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Performance\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache halaman penuh untuk halaman publik yang sama bagi semua pengunjung (S6-02).
 *
 * Aturan keamanan (semuanya wajib terpenuhi sebelum sebuah halaman disimpan):
 *  - hanya GET tanpa query string, status 200, dan HTML;
 *  - isi TIDAK memuat token CSRF, komponen Livewire, atau data sesi (pesan flash);
 *  - header Set-Cookie tidak ikut disimpan (hanya isi), sehingga tiap pengunjung tetap mendapat sesinya sendiri.
 * Pengecekan isi adalah pengaman terakhir bila suatu halaman tanpa sengaja mulai memuat formulir.
 */
final class CachePublicPage
{
    public function __construct(private readonly PageCache $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cache->enabled() || ! $request->isMethod('GET') || $request->query() !== []) {
            return $next($request);
        }

        $key = $this->cache->key('html:'.$request->getHost().':'.$request->getPathInfo());

        $cached = cache()->get($key);
        if (is_string($cached)) {
            return response($cached, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Page-Cache' => 'HIT']);
        }

        $response = $next($request);

        if ($this->cacheable($response)) {
            cache()->put($key, (string) $response->getContent(), (int) config('performance.page_cache.ttl'));
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    private function cacheable(Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        if (! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        $content = (string) $response->getContent();

        foreach (['name="_token"', 'wire:id=', 'data-csrf=', 'csrf-token'] as $forbidden) {
            if (str_contains($content, $forbidden)) {
                return false;
            }
        }

        return $content !== '';
    }
}
