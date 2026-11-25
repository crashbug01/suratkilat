<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

/**
 * Kontrak untuk setiap definisi surat yang diseed (satu kelas per jenis surat).
 */
interface LetterDefinition
{
    /**
     * Kolom letter_types, ditambah 'category' (slug kategori) dan 'faqs' (opsional).
     *
     * @return array<string, mixed>
     */
    public static function definition(): array;

    /**
     * Data contoh yang lolos validasi skema; dipakai tes dan sprint review.
     *
     * @return array<string, string>
     */
    public static function sample(): array;
}
