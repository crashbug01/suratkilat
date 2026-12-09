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
        public ?string $autocomplete = null,
    ) {}

    /** Batas panjang dari aturan "max:N" untuk atribut maxlength (hanya teks dan textarea). */
    public function maxLength(): ?int
    {
        if (! in_array($this->type, [FieldType::Text, FieldType::Textarea], true)) {
            return null;
        }

        foreach ($this->rules as $rule) {
            if (preg_match('/^max:(\d+)$/', $rule, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    /** Petunjuk papan ketik di ponsel: email, numeric (digits), atau tel. */
    public function inputMode(): ?string
    {
        if ($this->type !== FieldType::Text) {
            return null;
        }

        foreach ($this->rules as $rule) {
            if ($rule === 'email') {
                return 'email';
            }
            if (str_starts_with($rule, 'digits:') || $rule === 'integer') {
                return 'numeric';
            }
        }

        return $this->autocomplete === 'tel' ? 'tel' : null;
    }
}
