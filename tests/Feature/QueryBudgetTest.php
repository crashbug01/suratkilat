<?php

declare(strict_types=1);

use App\Models\LetterType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Penjaga regresi performa: jumlah query per halaman tidak boleh melonjak diam-diam (N+1).
 * Batas sengaja longgar di atas angka sekarang; ubah hanya dengan alasan yang jelas.
 */
beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function queryCount(callable $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

it('menjaga jumlah query halaman publik', function (string $path, int $budget) {
    $count = queryCount(fn () => $this->get($path)->assertOk());

    expect($count)->toBeLessThanOrEqual($budget);
})->with([
    'beranda' => ['/', 6],
    'kategori' => ['/kategori/surat-izin', 6],
    'halaman statis' => ['/tentang', 3],
    'halaman surat' => ['/surat-izin-sakit', 16],
]);

it('tidak menambah query surat saat jumlah surat bertambah (tanpa N+1 di beranda)', function () {
    $before = queryCount(fn () => $this->get('/'));

    LetterType::factory()->count(15)->create();
    $after = queryCount(fn () => $this->get('/'));

    expect($after)->toBe($before);
});

it('menjaga ukuran HTML halaman di bawah anggaran', function (string $path, int $maxKilobytes) {
    $bytes = strlen($this->get($path)->assertOk()->getContent());

    expect($bytes / 1024)->toBeLessThan($maxKilobytes);
})->with([
    'beranda' => ['/', 40],
    'halaman surat' => ['/surat-izin-sakit', 90],
    'halaman statis' => ['/kebijakan-privasi', 40],
]);
