<?php

declare(strict_types=1);

namespace App\Services\Letter;

use App\Services\Letter\Exceptions\TemplateSyntaxException;
use App\Services\Letter\Template\IfNode;
use App\Services\Letter\Template\TemplateNode;
use App\Services\Letter\Template\TextNode;
use App\Services\Letter\Template\VarNode;

/**
 * Pengurai template surat. Hanya mengenal empat bentuk sintaks:
 *
 *   {{ kunci }}                       sisipkan nilai field
 *   {{#if kunci}} ... {{/if}}         tampilkan bila field terisi
 *   {{#if kunci == "nilai"}} ...      bandingkan dengan teks (juga !=)
 *   {{else}}                          cabang alternatif (opsional)
 *
 * Template hanya diurai menjadi pohon data lalu ditafsirkan oleh LetterRenderer.
 * Tidak ada eval, include, atau pemanggilan fungsi (PRD 10.2 dan 12).
 */
final class TemplateParser
{
    private const KEY = '[a-z][a-z0-9_]*';

    /**
     * @return list<TemplateNode>
     *
     * @throws TemplateSyntaxException
     */
    public function parse(string $template): array
    {
        $tokens = $this->tokenize($template);
        $position = 0;
        $nodes = $this->parseNodes($tokens, $position);

        if ($position < count($tokens)) {
            throw new TemplateSyntaxException('Ada {{else}} atau {{/if}} yang tidak berpasangan dengan {{#if ...}}.');
        }

        return $nodes;
    }

    /**
     * Seluruh kunci field yang dipakai template (placeholder dan kondisi), tanpa duplikat.
     *
     * @param  list<TemplateNode>  $nodes
     * @return list<string>
     */
    public function variables(array $nodes): array
    {
        $keys = [];
        $this->collect($nodes, $keys);

        return array_keys($keys);
    }

    /**
     * @param  list<TemplateNode>  $nodes
     * @param  array<string, true>  $keys
     */
    private function collect(array $nodes, array &$keys): void
    {
        foreach ($nodes as $node) {
            if ($node instanceof VarNode) {
                $keys[$node->key] = true;
            } elseif ($node instanceof IfNode) {
                $keys[$node->key] = true;
                $this->collect($node->then, $keys);
                $this->collect($node->else, $keys);
            }
        }
    }

    /**
     * @return list<array{type: string, value?: string, key?: string, operator?: string|null, literal?: string|null}>
     */
    private function tokenize(string $template): array
    {
        $parts = preg_split('/(\{\{.*?\}\})/su', $template, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $tokens = [];

        foreach ($parts ?: [] as $part) {
            if (! str_starts_with($part, '{{')) {
                if (str_contains($part, '{{') || str_contains($part, '}}')) {
                    throw new TemplateSyntaxException('Ada tanda {{ atau }} yang tidak lengkap.');
                }
                $tokens[] = ['type' => 'text', 'value' => $part];

                continue;
            }

            // Urutan penting: {{else}} juga cocok dengan pola placeholder, jadi diperiksa lebih dulu.
            if (preg_match('/^\{\{\s*else\s*\}\}$/', $part)) {
                $tokens[] = ['type' => 'else'];
            } elseif (preg_match('/^\{\{\s*#if\s+('.self::KEY.')(?:\s*(==|!=)\s*(?:"([^"]*)"|\'([^\']*)\'))?\s*\}\}$/', $part, $m, PREG_UNMATCHED_AS_NULL)) {
                $tokens[] = ['type' => 'if', 'key' => $m[1], 'operator' => $m[2] ?? null, 'literal' => $m[3] ?? $m[4] ?? null];
            } elseif (preg_match('/^\{\{\s*\/if\s*\}\}$/', $part)) {
                $tokens[] = ['type' => 'endif'];
            } elseif (preg_match('/^\{\{\s*('.self::KEY.')\s*\}\}$/', $part, $m)) {
                $tokens[] = ['type' => 'var', 'key' => $m[1]];
            } else {
                throw new TemplateSyntaxException("Sintaks template tidak dikenali: {$part}");
            }
        }

        return $tokens;
    }

    /**
     * Berhenti (tanpa mengonsumsi) saat bertemu {{else}} atau {{/if}}.
     *
     * @param  list<array<string, mixed>>  $tokens
     * @return list<TemplateNode>
     */
    private function parseNodes(array $tokens, int &$position): array
    {
        $nodes = [];
        $count = count($tokens);

        while ($position < $count) {
            $token = $tokens[$position];

            if ($token['type'] === 'else' || $token['type'] === 'endif') {
                break;
            }

            $position++;

            if ($token['type'] === 'text') {
                $nodes[] = new TextNode((string) $token['value']);

                continue;
            }

            if ($token['type'] === 'var') {
                $nodes[] = new VarNode((string) $token['key']);

                continue;
            }

            $then = $this->parseNodes($tokens, $position);
            $else = [];

            if (($tokens[$position]['type'] ?? null) === 'else') {
                $position++;
                $else = $this->parseNodes($tokens, $position);
            }

            if (($tokens[$position]['type'] ?? null) !== 'endif') {
                throw new TemplateSyntaxException('Blok {{#if ...}} tidak ditutup dengan {{/if}}, atau memiliki {{else}} ganda.');
            }
            $position++;

            /** @var '=='|'!='|null $operator */
            $operator = $token['operator'];
            $nodes[] = new IfNode((string) $token['key'], $operator, $token['literal'], $then, $else);
        }

        return $nodes;
    }
}
