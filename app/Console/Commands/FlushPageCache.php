<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Performance\PageCache;
use Illuminate\Console\Command;

class FlushPageCache extends Command
{
    protected $signature = 'pages:flush';

    protected $description = 'Mengosongkan cache halaman publik, sitemap, footer, dan hasil render panduan';

    public function handle(PageCache $cache): int
    {
        $cache->flush();
        $this->info('Cache halaman dikosongkan.');

        return self::SUCCESS;
    }
}
