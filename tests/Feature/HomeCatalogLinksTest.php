<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;

it('menautkan kategori dan surat di katalog beranda', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('category.show', 'surat-izin').'"', false)
        ->assertSee('href="'.route('letter.show', 'surat-izin-sakit').'"', false)
        ->assertSee('Surat Izin Sakit');
});
