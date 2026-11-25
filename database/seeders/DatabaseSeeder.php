<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LetterCategorySeeder::class,
            LetterTypeSeeder::class,
            // Hari 4: sembilan surat lain ditambahkan lewat LetterTypeSeeder::DEFINITIONS
        ]);
    }
}
