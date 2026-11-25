<?php

declare(strict_types=1);

use App\Services\Letter\DateFormatter;

it('memformat tanggal panjang Indonesia', function () {
    $formatter = new DateFormatter;

    expect($formatter->long('2026-11-15'))->toBe('15 November 2026')
        ->and($formatter->long('2026-01-05'))->toBe('5 Januari 2026');
});

it('memakai nama bulan lokal untuk semua bulan', function () {
    $formatter = new DateFormatter;
    $expected = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    foreach ($expected as $index => $name) {
        $month = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

        expect($formatter->long("2026-{$month}-01"))->toBe("1 {$name} 2026")
            ->and($formatter->monthName($index + 1))->toBe($name);
    }
});

it('menambahkan nama hari', function () {
    $formatter = new DateFormatter;

    expect($formatter->longWithDay('2026-11-18'))->toBe('Rabu, 18 November 2026')
        ->and($formatter->longWithDay('2026-11-15'))->toBe('Minggu, 15 November 2026');
});

it('menerima objek tanggal', function () {
    $formatter = new DateFormatter;

    expect($formatter->long(new DateTimeImmutable('2026-12-31 23:59:59')))->toBe('31 Desember 2026');
});

it('mengembalikan teks kosong untuk tanggal kosong atau tidak valid', function () {
    $formatter = new DateFormatter;

    foreach ([null, '', '   ', 'bukan tanggal', '2026-02-30', '2026-13-01', '2026-2-3', '18/11/2026'] as $value) {
        expect($formatter->long($value))->toBe('')
            ->and($formatter->parse($value))->toBeNull();
    }
});

it('menerima 29 Februari hanya pada tahun kabisat', function () {
    $formatter = new DateFormatter;

    expect($formatter->long('2028-02-29'))->toBe('29 Februari 2028')
        ->and($formatter->long('2026-02-29'))->toBe('');
});

it('menyusun tempat dan tanggal surat', function () {
    $formatter = new DateFormatter;

    expect($formatter->placeAndDate('Bandung', '2026-11-18'))->toBe('Bandung, 18 November 2026')
        ->and($formatter->placeAndDate('  Bandung ', '2026-11-18'))->toBe('Bandung, 18 November 2026')
        ->and($formatter->placeAndDate('', '2026-11-18'))->toBe('18 November 2026')
        ->and($formatter->placeAndDate('Bandung', null))->toBe('Bandung')
        ->and($formatter->placeAndDate('', null))->toBe('');
});
