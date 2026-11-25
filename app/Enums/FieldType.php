<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipe field yang dikenali mesin formulir (PRD 10.2).
 */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Date = 'date';
    case Select = 'select';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Teks satu baris',
            self::Textarea => 'Teks beberapa baris',
            self::Date => 'Tanggal',
            self::Select => 'Pilihan',
        };
    }
}
