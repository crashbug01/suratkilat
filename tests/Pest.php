<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// withoutVite(): tes tidak bergantung pada aset yang sudah dibangun (npm run build).
// Livewire::flushState(): Livewire menyimpan penanda statis "sudah merender komponen" yang baru direset di Octane.
// Dalam satu proses PHPUnit, tes Livewire sebelumnya membuat penanda itu menyala sehingga aset Livewire ikut
// disuntikkan ke halaman yang tidak memuat komponen. Di produksi (satu proses per permintaan) hal ini tidak terjadi.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->withoutVite();
        Livewire::flushState();
    })
    ->in('Feature');
