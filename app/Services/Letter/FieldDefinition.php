<?php

declare(strict_types=1);

namespace App\Services\Letter;

use App\Enums\FieldType;

/**
 * Definisi satu field formulir yang sudah divalidasi dan dinormalkan.
 */
final readonly class FieldDefinition
{
    /**
     * @param  list<string>  $rules  aturan validasi Laravel (tanpa awalan)
     * @param  array<string, string>  $options  nilai => label, hanya untuk tipe Select
     */
    public function __construct(
        public string $key,
        public string $label,
        public FieldType $type,
        public bool $required,
        public array $rules,
        public ?string $default,
        public ?string $help,
        public ?string $placeholder,
        public array $options,
    ) {}
}
