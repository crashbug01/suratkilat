<?php

declare(strict_types=1);

namespace App\Services\Performance;

use Closure;
use Illuminate\Contracts\Cache\Repository;

/**
 * Cache halaman dan potongan dengan satu "versi" global. Mengubah konten (model tersimpan atau dihapus,
 * seeder, perintah pages:flush) cukup mengganti versi, sehingga semua kunci lama otomatis tidak terpakai
 * dan kedaluwarsa sendiri. Tidak perlu melacak kunci satu per satu.
 */
final class PageCache
{
    private const VERSION_KEY = 'pages.version';

    public function __construct(private readonly Repository $cache) {}

    public function enabled(): bool
    {
        return (bool) config('performance.page_cache.enabled');
    }

    public function version(): string
    {
        return (string) $this->cache->rememberForever(self::VERSION_KEY, fn () => $this->newVersion());
    }

    public function flush(): void
    {
        $this->cache->forever(self::VERSION_KEY, $this->newVersion());
    }

    public function key(string $name): string
    {
        return 'page:'.$this->version().':'.$name;
    }

    /**
     * Ambil dari cache bila aktif; bila mati, selalu hitung langsung (aman untuk lokal dan tes).
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $name, int $ttl, Closure $callback): mixed
    {
        if (! $this->enabled()) {
            return $callback();
        }

        return $this->cache->remember($this->key($name), $ttl, $callback);
    }

    private function newVersion(): string
    {
        return str_replace('.', '', sprintf('%.6f', microtime(true))).bin2hex(random_bytes(2));
    }
}
