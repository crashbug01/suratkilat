<?php

declare(strict_types=1);

it('memiliki pesan validasi berbahasa Indonesia untuk aturan yang dipakai skema', function () {
    expect(__('validation.required', ['attribute' => 'Nama'], 'id'))->toBe('Nama wajib diisi.')
        ->and(__('validation.max.string', ['attribute' => 'Nama', 'max' => 100], 'id'))->toBe('Nama tidak boleh lebih dari 100 karakter.')
        ->and(__('validation.in', ['attribute' => 'Pilihan'], 'id'))->toBe('Pilihan yang dipilih tidak valid.')
        ->and(__('validation.date_format', ['attribute' => 'Tanggal'], 'id'))->toBe('Tanggal harus berupa tanggal yang valid.');
});
