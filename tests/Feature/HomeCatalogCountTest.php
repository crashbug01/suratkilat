<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LetterTypeSeeder;

it('menampilkan jumlah surat terbit per kategori setelah seeding', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('Surat Izin')
        ->assertSee('3 surat')
        ->assertSee('4 surat');
});

it('menautkan seluruh 10 surat MVP dari beranda', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/')->assertOk();

    foreach (LetterTypeSeeder::DEFINITIONS as $class) {
        $response->assertSee('href="'.route('letter.show', $class::definition()['slug']).'"', false);
    }
});
