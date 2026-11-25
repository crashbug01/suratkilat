<?php

declare(strict_types=1);

/*
 * Pesan validasi berbahasa Indonesia untuk aturan yang dipakai FieldSchemaBuilder.
 * Tambahkan aturan lain di sini bila skema surat memakainya.
 * Nama atribut (:attribute) berasal dari label field di field_schema.
 */
return [
    'accepted' => ':attribute harus disetujui.',
    'after' => ':attribute harus setelah :date.',
    'after_or_equal' => ':attribute harus sama dengan atau setelah :date.',
    'before' => ':attribute harus sebelum :date.',
    'before_or_equal' => ':attribute harus sama dengan atau sebelum :date.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'date_format' => ':attribute harus berupa tanggal yang valid.',
    'different' => ':attribute dan :other harus berbeda.',
    'digits' => ':attribute harus terdiri dari :digits angka.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':attribute tidak boleh memiliki lebih dari :max butir.',
        'file' => ':attribute tidak boleh lebih dari :max kilobita.',
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'array' => ':attribute harus memiliki minimal :min butir.',
        'file' => ':attribute harus minimal :min kilobita.',
        'numeric' => ':attribute harus minimal :min.',
        'string' => ':attribute harus minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'regex' => ':attribute memiliki format yang tidak valid.',
    'required' => ':attribute wajib diisi.',
    'required_with' => ':attribute wajib diisi bila :values diisi.',
    'same' => ':attribute dan :other harus sama.',
    'string' => ':attribute harus berupa teks.',

    'custom' => [],
    'attributes' => [],
];
