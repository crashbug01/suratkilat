<?php

declare(strict_types=1);

namespace Database\Seeders\Letters;

/**
 * Pembuat definisi field agar kelas surat singkat dan konsisten.
 * Hasilnya adalah array biasa dengan bentuk yang sama seperti di field_schema.
 */
final class Fields
{
    /** @return array<string, mixed> */
    public static function text(string $key, string $label, bool $required = false, ?string $placeholder = null, ?string $help = null, int $max = 100, ?string $extraRules = null, ?string $autocomplete = null): array
    {
        return self::make($key, $label, 'text', self::rules($required, 'max:'.$max, $extraRules), $placeholder, $help, null, $autocomplete);
    }

    /** @return array<string, mixed> */
    public static function textarea(string $key, string $label, bool $required = false, ?string $placeholder = null, ?string $help = null, int $max = 1000): array
    {
        return self::make($key, $label, 'textarea', self::rules($required, 'max:'.$max, null), $placeholder, $help);
    }

    /** @return array<string, mixed> */
    public static function date(string $key, string $label, bool $required = false, ?string $default = null, ?string $help = null, ?string $extraRules = null, ?string $autocomplete = null): array
    {
        return self::make($key, $label, 'date', self::rules($required, null, $extraRules), null, $help, $default, $autocomplete);
    }

    /**
     * @param  array<string, string>  $options  nilai => label
     * @return array<string, mixed>
     */
    public static function select(string $key, string $label, array $options, bool $required = true, ?string $default = null, ?string $help = null): array
    {
        return self::make($key, $label, 'select', self::rules($required, null, null), null, $help, $default) + ['options' => $options];
    }

    /** NIK: 16 angka. @return array<string, mixed> */
    public static function nik(string $key, string $label, bool $required = true): array
    {
        return self::text($key, $label, $required, 'Contoh: 3273010101900001', '16 angka sesuai KTP.', 16, 'digits:16');
    }

    /**
     * Kota dan tanggal surat (dipakai hampir semua surat).
     *
     * @return list<array<string, mixed>>
     */
    public static function placeAndDate(): array
    {
        return [
            self::text('kota', 'Kota tempat surat dibuat', true, 'Contoh: Bandung', null, 60),
            self::date('tanggal_surat', 'Tanggal surat', true, 'today'),
        ];
    }

    /**
     * Penerima surat resmi (Yth. ...).
     *
     * @return list<array<string, mixed>>
     */
    public static function recipient(string $jabatanPlaceholder, bool $instansiRequired = false, string $instansiLabel = 'Nama sekolah, kampus, atau perusahaan'): array
    {
        return [
            self::text('tujuan_jabatan', 'Ditujukan kepada', true, $jabatanPlaceholder, 'Tulis jabatan atau sebutan penerima surat.'),
            self::text('tujuan_instansi', $instansiLabel, $instansiRequired, null, null, 100),
        ];
    }

    /** @return array<string, mixed> */
    private static function make(string $key, string $label, string $type, string $rules, ?string $placeholder, ?string $help, ?string $default = null, ?string $autocomplete = null): array
    {
        return array_filter([
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'rules' => $rules,
            'placeholder' => $placeholder,
            'help' => $help,
            'default' => $default,
            'autocomplete' => $autocomplete,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private static function rules(bool $required, ?string $max, ?string $extra): string
    {
        return implode('|', array_filter([$required ? 'required' : null, $max, $extra]));
    }
}
