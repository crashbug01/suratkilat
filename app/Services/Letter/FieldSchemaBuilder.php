<?php

declare(strict_types=1);

namespace App\Services\Letter;

use App\Enums\FieldType;
use App\Services\Letter\Exceptions\InvalidFieldSchemaException;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Mengubah letter_types.field_schema menjadi definisi form, aturan validasi,
 * nama atribut, dan nilai awal (PRD 10.2, UC-04).
 *
 * Bentuk skema:
 *   {"fields": [
 *     {"key": "nama", "label": "Nama lengkap", "type": "text", "rules": "required|max:100",
 *      "default": null, "help": "...", "placeholder": "...", "options": {"ya": "Ya"}, "autocomplete": "name"}
 *   ]}
 */
final class FieldSchemaBuilder
{
    private const KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /** Kata yang dipakai sintaks template dan tidak boleh menjadi key field. */
    private const RESERVED_KEYS = ['else'];

    /**
     * Token autocomplete yang diizinkan (WCAG 1.3.5, Identify Input Purpose). Hanya pakai untuk data
     * milik pengisi sendiri; untuk data orang lain biarkan kosong (diperlakukan "off").
     */
    private const AUTOCOMPLETE_TOKENS = [
        'off', 'name', 'given-name', 'family-name', 'email', 'tel', 'street-address', 'address-line1',
        'postal-code', 'organization', 'organization-title', 'bday',
    ];

    private const OPTION_VALUE_PATTERN = '/^[A-Za-z0-9_-]+$/';

    /** Aturan yang parameternya menunjuk field lain dan perlu diberi awalan. */
    private const FIELD_REFERENCE_RULES = ['after', 'after_or_equal', 'before', 'before_or_equal', 'same', 'different', 'required_with'];

    /**
     * @param  array<string, mixed>  $schema
     * @return list<FieldDefinition>
     *
     * @throws InvalidFieldSchemaException
     */
    public function fields(array $schema): array
    {
        $raw = $schema['fields'] ?? null;
        if (! is_array($raw)) {
            throw new InvalidFieldSchemaException('Skema field harus memuat daftar "fields".');
        }

        $definitions = [];
        $seen = [];

        foreach (array_values($raw) as $index => $field) {
            $position = $index + 1;
            if (! is_array($field)) {
                throw new InvalidFieldSchemaException("Field nomor {$position} harus berupa objek.");
            }

            $key = $field['key'] ?? null;
            if (! is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1) {
                throw new InvalidFieldSchemaException("Field nomor {$position}: key harus huruf kecil, angka, atau garis bawah, dan diawali huruf.");
            }
            if (in_array($key, self::RESERVED_KEYS, true)) {
                throw new InvalidFieldSchemaException("Field nomor {$position}: key \"{$key}\" dicadangkan untuk sintaks template.");
            }
            if (isset($seen[$key])) {
                throw new InvalidFieldSchemaException("Key \"{$key}\" dipakai lebih dari sekali.");
            }
            $seen[$key] = true;

            $label = $field['label'] ?? null;
            if (! is_string($label) || trim($label) === '') {
                throw new InvalidFieldSchemaException("Field \"{$key}\": label wajib diisi.");
            }

            $type = FieldType::tryFrom((string) ($field['type'] ?? ''));
            if ($type === null) {
                throw new InvalidFieldSchemaException("Field \"{$key}\": tipe tidak dikenal.");
            }

            $options = $this->options($key, $type, $field['options'] ?? null);
            $userRules = $this->userRules($key, $field['rules'] ?? []);
            $rules = $this->compileRules($type, $userRules, $options);

            $default = $field['default'] ?? null;
            if ($default !== null && ! is_scalar($default)) {
                throw new InvalidFieldSchemaException("Field \"{$key}\": default harus berupa teks.");
            }

            $autocomplete = $field['autocomplete'] ?? null;
            if ($autocomplete !== null && (! is_string($autocomplete) || ! in_array($autocomplete, self::AUTOCOMPLETE_TOKENS, true))) {
                throw new InvalidFieldSchemaException("Field \"{$key}\": autocomplete tidak dikenal.");
            }

            $definitions[] = new FieldDefinition(
                key: $key,
                label: trim($label),
                type: $type,
                required: $rules[0] === 'required',
                rules: $rules,
                default: $default === null ? null : (string) $default,
                help: isset($field['help']) ? (string) $field['help'] : null,
                placeholder: isset($field['placeholder']) ? (string) $field['placeholder'] : null,
                options: $options,
                autocomplete: $autocomplete,
            );
        }

        return $definitions;
    }

    /**
     * Aturan validasi untuk Validator Laravel. Dengan $prefix = 'data', kuncinya menjadi
     * "data.nama" (cocok untuk properti Livewire $data).
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, list<string>>
     */
    public function rules(array $schema, string $prefix = ''): array
    {
        $fields = $this->fields($schema);
        $known = array_flip(array_map(fn (FieldDefinition $f) => $f->key, $fields));
        $rules = [];

        foreach ($fields as $field) {
            $rules[$this->path($prefix, $field->key)] = array_map(
                fn (string $rule) => $this->prefixReference($rule, $known, $prefix),
                $field->rules,
            );
        }

        return $rules;
    }

    /**
     * Nama atribut untuk pesan galat: "data.nama" => "Nama lengkap".
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, string>
     */
    public function attributes(array $schema, string $prefix = ''): array
    {
        $attributes = [];
        foreach ($this->fields($schema) as $field) {
            $attributes[$this->path($prefix, $field->key)] = $field->label;
        }

        return $attributes;
    }

    /**
     * Nilai awal formulir. Default "today" pada field tanggal menjadi tanggal hari ini.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, string>
     */
    public function defaults(array $schema, ?DateTimeInterface $today = null): array
    {
        $defaults = [];
        foreach ($this->fields($schema) as $field) {
            $value = $field->default ?? '';
            if ($field->type === FieldType::Date && $value === 'today') {
                $value = ($today !== null ? DateTimeImmutable::createFromInterface($today) : new DateTimeImmutable('today'))->format('Y-m-d');
            }
            $defaults[$field->key] = $value;
        }

        return $defaults;
    }

    /** @return array<string, string> */
    private function options(string $key, FieldType $type, mixed $options): array
    {
        if ($type !== FieldType::Select) {
            return [];
        }

        if (! is_array($options) || $options === []) {
            throw new InvalidFieldSchemaException("Field \"{$key}\": tipe select wajib punya options.");
        }

        $result = [];
        foreach ($options as $value => $label) {
            $value = (string) $value;
            if (preg_match(self::OPTION_VALUE_PATTERN, $value) !== 1) {
                throw new InvalidFieldSchemaException("Field \"{$key}\": nilai pilihan \"{$value}\" hanya boleh huruf, angka, garis bawah, atau tanda hubung.");
            }
            if (! is_string($label) || trim($label) === '') {
                throw new InvalidFieldSchemaException("Field \"{$key}\": label pilihan \"{$value}\" wajib diisi.");
            }
            $result[$value] = trim($label);
        }

        return $result;
    }

    /** @return list<string> */
    private function userRules(string $key, mixed $rules): array
    {
        if (is_string($rules)) {
            $rules = explode('|', $rules);
        }
        if (! is_array($rules)) {
            throw new InvalidFieldSchemaException("Field \"{$key}\": rules harus berupa teks \"a|b\" atau daftar.");
        }

        $clean = [];
        foreach ($rules as $rule) {
            if (! is_string($rule)) {
                throw new InvalidFieldSchemaException("Field \"{$key}\": setiap aturan harus berupa teks.");
            }
            $rule = trim($rule);
            if ($rule !== '') {
                $clean[] = $rule;
            }
        }

        return $clean;
    }

    /**
     * Urutan: required|nullable, aturan bawaan tipe, lalu aturan dari skema.
     * Batas panjang bawaan dipasang bila skema tidak menentukan sendiri.
     *
     * @param  list<string>  $userRules
     * @param  array<string, string>  $options
     * @return list<string>
     */
    private function compileRules(FieldType $type, array $userRules, array $options): array
    {
        $required = in_array('required', $userRules, true);
        $rest = array_values(array_filter($userRules, fn (string $r) => ! in_array($r, ['required', 'nullable'], true)));
        $names = array_map(fn (string $r) => explode(':', $r, 2)[0], $rest);

        $rules = [$required ? 'required' : 'nullable'];

        $typeRules = match ($type) {
            FieldType::Text, FieldType::Textarea => ['string'],
            FieldType::Date => ['date_format:Y-m-d'],
            FieldType::Select => ['in:'.implode(',', array_keys($options))],
        };

        foreach ($typeRules as $rule) {
            if (! in_array(explode(':', $rule, 2)[0], $names, true)) {
                $rules[] = $rule;
            }
        }

        if (! in_array('max', $names, true)) {
            if ($type === FieldType::Text) {
                $rules[] = 'max:255';
            } elseif ($type === FieldType::Textarea) {
                $rules[] = 'max:2000';
            }
        }

        return [...$rules, ...$rest];
    }

    /** @param  array<string, int>  $known */
    private function prefixReference(string $rule, array $known, string $prefix): string
    {
        if ($prefix === '' || ! str_contains($rule, ':')) {
            return $rule;
        }

        [$name, $parameters] = explode(':', $rule, 2);
        if (! in_array($name, self::FIELD_REFERENCE_RULES, true)) {
            return $rule;
        }

        $mapped = array_map(
            fn (string $p) => isset($known[$p]) ? $this->path($prefix, $p) : $p,
            explode(',', $parameters),
        );

        return $name.':'.implode(',', $mapped);
    }

    private function path(string $prefix, string $key): string
    {
        return $prefix === '' ? $key : $prefix.'.'.$key;
    }
}
