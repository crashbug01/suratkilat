<?php

declare(strict_types=1);

namespace App\Services\Letter;

use App\Enums\FieldType;
use App\Models\LetterType;
use App\Services\Letter\Exceptions\InvalidFieldSchemaException;
use App\Services\Letter\Exceptions\TemplateSyntaxException;
use App\Services\Letter\Template\IfNode;
use App\Services\Letter\Template\TemplateNode;
use App\Services\Letter\Template\TextNode;
use App\Services\Letter\Template\VarNode;

/**
 * Menggabungkan struktur surat baku (tempat-tanggal, nomor, perihal, tujuan, salam,
 * isi, penutup, tanda tangan) dengan isi dari body_template (PRD 6.3 dan 10.2).
 *
 * Opsi struktur dibaca dari letter_types.format_options. Semua kunci bersifat opsional:
 *   show_nomor, show_lampiran, show_perihal  bool, aktifkan baris Nomor/Lampiran/Hal
 *   nomor, lampiran, perihal                 template baris tersebut (bawaan "{{ nomor }}", dst.)
 *   recipient                                daftar template baris alamat tujuan
 *   title                                    judul surat di tengah, mis. "SURAT KUASA" (template)
 *   salutation                               salam pembuka (bawaan "Dengan hormat,"; "" untuk tanpa salam)
 *   closing                                  salam penutup (template; bawaan "Hormat saya,")
 *   signer                                   template nama penanda tangan (bawaan "{{ nama }}")
 *   cosigner_closing, cosigner_name          penanda tangan kedua di kiri (mis. "Penerima Kuasa,"), template
 *   date_position                            "top" (bawaan) atau "bottom": tempat-tanggal di atas tanda tangan
 *   place_key, date_key                      field tempat dan tanggal surat (bawaan "kota", "tanggal_surat")
 *
 * Aturan isi:
 *  - Baris kosong di template = paragraf baru; baris tunggal dianggap lanjutan (jadi spasi).
 *  - Akhiri baris template dengan "\" untuk memaksa baris baru (mis. daftar "Nama: ...").
 *  - Nilai pengguna disisipkan apa adanya dan TIDAK pernah diurai ulang sebagai template.
 *  - Teks tidak di-escape di sini; Blade yang meng-escape saat ditampilkan.
 */
final class LetterRenderer
{
    private const DEFAULT_PLACE_KEY = 'kota';

    private const DEFAULT_DATE_KEY = 'tanggal_surat';

    public function __construct(
        private readonly TemplateParser $parser = new TemplateParser,
        private readonly FieldSchemaBuilder $schemas = new FieldSchemaBuilder,
        private readonly DateFormatter $dates = new DateFormatter,
    ) {}

    /** Jalan pintas untuk model LetterType. */
    public function renderFor(LetterType $type, array $data, bool $preview = false): RenderedLetter
    {
        return $this->render(
            $type->field_schema ?? [],
            (string) $type->body_template,
            $type->format_options ?? [],
            $data,
            $preview,
        );
    }

    /**
     * @param  array<string, mixed>  $schema  isi kolom field_schema
     * @param  array<string, mixed>  $formatOptions  isi kolom format_options
     * @param  array<string, mixed>  $data  isian pengguna (key => nilai)
     * @param  bool  $preview  bila true, field wajib yang kosong tampil sebagai "[Label]"
     *
     * @throws InvalidFieldSchemaException
     * @throws TemplateSyntaxException
     */
    public function render(array $schema, string $bodyTemplate, array $formatOptions, array $data, bool $preview = false): RenderedLetter
    {
        $fields = [];
        foreach ($this->schemas->fields($schema) as $field) {
            $fields[$field->key] = $field;
        }

        $line = fn (string $template): string => $this->line($template, $fields, $data, $preview);

        $placeKey = (string) ($formatOptions['place_key'] ?? self::DEFAULT_PLACE_KEY);
        $dateKey = (string) ($formatOptions['date_key'] ?? self::DEFAULT_DATE_KEY);
        $place = $this->display($fields, $data, $placeKey, $preview);
        $dateRaw = $this->raw($fields, $data, $dateKey);
        $dateText = $dateRaw !== '' ? $this->dates->long($dateRaw) : $this->display($fields, $data, $dateKey, $preview);

        $recipient = [];
        foreach ((array) ($formatOptions['recipient'] ?? []) as $template) {
            $text = $line((string) $template);
            if ($text !== '') {
                $recipient[] = $text;
            }
        }

        $body = $this->evaluate($this->parser->parse($bodyTemplate), $fields, $data, $preview);

        $title = isset($formatOptions['title']) ? $line((string) $formatOptions['title']) : '';
        $cosignerClosing = isset($formatOptions['cosigner_closing']) ? $line((string) $formatOptions['cosigner_closing']) : '';
        $cosignerName = isset($formatOptions['cosigner_name']) ? $line((string) $formatOptions['cosigner_name']) : '';
        $hasCosigner = $cosignerClosing !== '' || $cosignerName !== '';

        return new RenderedLetter(
            placeDate: $this->joinPlaceDate($place, $dateText),
            nomor: $this->optionalLine($formatOptions, 'show_nomor', 'nomor', '{{ nomor }}', $line),
            lampiran: $this->optionalLine($formatOptions, 'show_lampiran', 'lampiran', '{{ lampiran }}', $line),
            perihal: $this->optionalLine($formatOptions, 'show_perihal', 'perihal', '{{ perihal }}', $line),
            recipient: $recipient,
            salutation: (string) ($formatOptions['salutation'] ?? 'Dengan hormat,'),
            paragraphs: $this->paragraphs($body),
            closing: $line((string) ($formatOptions['closing'] ?? 'Hormat saya,')),
            signerName: $line((string) ($formatOptions['signer'] ?? '{{ nama }}')),
            title: $title === '' ? null : $title,
            dateAtBottom: ($formatOptions['date_position'] ?? 'top') === 'bottom',
            cosignerClosing: $hasCosigner ? $cosignerClosing : null,
            cosignerName: $hasCosigner ? $cosignerName : null,
        );
    }

    /**
     * Kunci yang dipakai template tetapi tidak ada di skema (UC-17: penyimpanan ditolak).
     * Mencakup body_template, baris struktur di format_options, serta field tempat/tanggal.
     *
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $formatOptions
     * @return list<string>
     *
     * @throws InvalidFieldSchemaException
     * @throws TemplateSyntaxException
     */
    public function undefinedKeys(array $schema, string $bodyTemplate, array $formatOptions): array
    {
        $defined = array_map(fn (FieldDefinition $f) => $f->key, $this->schemas->fields($schema));

        $templates = [$bodyTemplate];
        foreach (['title', 'closing', 'cosigner_closing', 'cosigner_name', 'nomor', 'lampiran', 'perihal', 'signer'] as $option) {
            if (isset($formatOptions[$option])) {
                $templates[] = (string) $formatOptions[$option];
            }
        }
        foreach ((array) ($formatOptions['recipient'] ?? []) as $template) {
            $templates[] = (string) $template;
        }

        $used = [
            (string) ($formatOptions['place_key'] ?? self::DEFAULT_PLACE_KEY),
            (string) ($formatOptions['date_key'] ?? self::DEFAULT_DATE_KEY),
        ];
        foreach ($templates as $template) {
            $used = [...$used, ...$this->parser->variables($this->parser->parse($template))];
        }

        return array_values(array_diff(array_unique($used), $defined));
    }

    /** @param  callable(string): string  $line */
    private function optionalLine(array $options, string $flag, string $templateKey, string $default, callable $line): ?string
    {
        if (! ($options[$flag] ?? false)) {
            return null;
        }

        $text = $line((string) ($options[$templateKey] ?? $default));

        return $text === '' ? null : $text;
    }

    private function joinPlaceDate(string $place, string $date): string
    {
        return match (true) {
            $place === '' => $date,
            $date === '' => $place,
            default => $place.', '.$date,
        };
    }

    /** @param  array<string, FieldDefinition>  $fields */
    private function line(string $template, array $fields, array $data, bool $preview): string
    {
        $text = $this->evaluate($this->parser->parse($template), $fields, $data, $preview);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param  list<TemplateNode>  $nodes
     * @param  array<string, FieldDefinition>  $fields
     */
    private function evaluate(array $nodes, array $fields, array $data, bool $preview): string
    {
        $output = '';

        foreach ($nodes as $node) {
            if ($node instanceof TextNode) {
                $output .= $this->softWrap($node->text);
            } elseif ($node instanceof VarNode) {
                $output .= $this->display($fields, $data, $node->key, $preview);
            } elseif ($node instanceof IfNode) {
                $branch = $this->test($node, $fields, $data) ? $node->then : $node->else;
                $output .= $this->evaluate($branch, $fields, $data, $preview);
            }
        }

        return $output;
    }

    /**
     * Baris tunggal di template = lanjutan kalimat (menjadi spasi); baris kosong tetap pemisah
     * paragraf; "\" di akhir baris memaksa baris baru.
     */
    private function softWrap(string $text): string
    {
        $hardBreak = "\u{E000}";

        $text = str_replace("\r\n", "\n", $text);
        $text = str_replace("\\\n", $hardBreak, $text);
        $text = (string) preg_replace('/(?<![\n\x{E000}])\n(?!\n)/u', ' ', $text);

        return str_replace($hardBreak, "\n", $text);
    }

    /** @param  array<string, FieldDefinition>  $fields */
    private function test(IfNode $node, array $fields, array $data): bool
    {
        $raw = $this->raw($fields, $data, $node->key);

        return match ($node->operator) {
            '==' => $raw === $node->literal,
            '!=' => $raw !== $node->literal,
            default => $raw !== '',
        };
    }

    /**
     * Nilai siap tampil. Tanggal diformat Indonesia, pilihan menjadi labelnya.
     * Pada mode pratinjau, field wajib yang kosong tampil sebagai "[Label]".
     *
     * @param  array<string, FieldDefinition>  $fields
     */
    private function display(array $fields, array $data, string $key, bool $preview): string
    {
        $field = $fields[$key] ?? null;
        if ($field === null) {
            return '';
        }

        $raw = $this->raw($fields, $data, $key);

        if ($raw === '') {
            return $preview && $field->required ? '['.$field->label.']' : '';
        }

        return match ($field->type) {
            FieldType::Date => $this->dates->long($raw),
            FieldType::Select => $field->options[$raw] ?? '',
            default => $raw,
        };
    }

    /**
     * Nilai mentah yang sudah dibersihkan; '' bila kosong, tidak dikenal, atau tidak valid
     * (tanggal rusak, pilihan di luar daftar).
     *
     * @param  array<string, FieldDefinition>  $fields
     */
    private function raw(array $fields, array $data, string $key): string
    {
        $field = $fields[$key] ?? null;
        $value = $data[$key] ?? null;

        if ($field === null || ! is_scalar($value)) {
            return '';
        }

        // Buang karakter kontrol (kecuali tab dan baris baru) yang bisa merusak PDF.
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $value);
        $text = str_replace("\r\n", "\n", $text);

        $text = $field->type === FieldType::Textarea
            ? trim((string) preg_replace('/[ \t]+/', ' ', $text))
            : trim((string) preg_replace('/\s+/u', ' ', $text));

        return match ($field->type) {
            FieldType::Date => $this->dates->parse($text) !== null ? $text : '',
            FieldType::Select => array_key_exists($text, $field->options) ? $text : '',
            default => $text,
        };
    }

    /** @return list<string> */
    private function paragraphs(string $body): array
    {
        $paragraphs = [];

        foreach (preg_split('/\n{2,}/', $body) ?: [] as $chunk) {
            $chunk = (string) preg_replace('/[ \t]+/', ' ', $chunk);
            $lines = array_map('trim', explode("\n", $chunk));
            $chunk = trim(implode("\n", $lines));

            if ($chunk !== '') {
                $paragraphs[] = $chunk;
            }
        }

        return $paragraphs;
    }
}
