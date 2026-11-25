<?php

declare(strict_types=1);

namespace App\Services\Letter;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Format tanggal Indonesia (PRD 6.3), mis. 15 November 2026.
 *
 * Nama bulan dan hari ditulis sendiri agar hasilnya tidak bergantung pada
 * locale server atau ekstensi intl.
 */
final class DateFormatter
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Indeks sesuai format "w" PHP: 0 = Minggu. */
    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * Terima objek tanggal atau teks Y-m-d. Kembalikan null bila kosong atau tidak valid
     * (mis. 2026-02-30), sehingga pratinjau tidak error saat pengguna masih mengetik.
     */
    public function parse(DateTimeInterface|string|null $value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }

    /** Contoh: 15 November 2026. Teks kosong bila tanggal kosong atau tidak valid. */
    public function long(DateTimeInterface|string|null $value): string
    {
        $date = $this->parse($value);
        if ($date === null) {
            return '';
        }

        return sprintf('%d %s %d', (int) $date->format('j'), self::MONTHS[(int) $date->format('n')], (int) $date->format('Y'));
    }

    /** Contoh: Rabu, 18 November 2026. */
    public function longWithDay(DateTimeInterface|string|null $value): string
    {
        $date = $this->parse($value);
        if ($date === null) {
            return '';
        }

        return self::DAYS[(int) $date->format('w')].', '.$this->long($date);
    }

    /** Contoh: Bandung, 18 November 2026. Bagian yang kosong dilewati. */
    public function placeAndDate(string $place, DateTimeInterface|string|null $value): string
    {
        $place = trim($place);
        $date = $this->long($value);

        return match (true) {
            $place === '' => $date,
            $date === '' => $place,
            default => $place.', '.$date,
        };
    }

    public function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? '';
    }
}
