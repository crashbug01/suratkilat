<?php

declare(strict_types=1);

use App\Services\Letter\Exceptions\TemplateSyntaxException;
use App\Services\Letter\Template\IfNode;
use App\Services\Letter\Template\TextNode;
use App\Services\Letter\Template\VarNode;
use App\Services\Letter\TemplateParser;

it('mengurai teks dan placeholder', function () {
    $nodes = (new TemplateParser)->parse('Halo {{ nama }}, selamat datang.');

    expect($nodes)->toHaveCount(3)
        ->and($nodes[0])->toBeInstanceOf(TextNode::class)
        ->and($nodes[1])->toBeInstanceOf(VarNode::class)
        ->and($nodes[1]->key)->toBe('nama')
        ->and($nodes[2]->text)->toBe(', selamat datang.');
});

it('menerima spasi bebas di dalam kurung kurawal', function () {
    $nodes = (new TemplateParser)->parse('{{nama}} {{   kota   }}');

    expect($nodes[0]->key)->toBe('nama')
        ->and($nodes[2]->key)->toBe('kota');
});

it('mengurai blok kondisi dengan cabang else', function () {
    $nodes = (new TemplateParser)->parse('{{#if a}}ya{{else}}tidak{{/if}}');
    $if = $nodes[0];

    expect($if)->toBeInstanceOf(IfNode::class)
        ->and($if->key)->toBe('a')
        ->and($if->operator)->toBeNull()
        ->and($if->then[0]->text)->toBe('ya')
        ->and($if->else[0]->text)->toBe('tidak');
});

it('mengurai perbandingan dengan tanda kutip ganda maupun tunggal', function () {
    $parser = new TemplateParser;

    $double = $parser->parse('{{#if pilihan == "ya"}}x{{/if}}')[0];
    $single = $parser->parse("{{#if pilihan != 'ya'}}x{{/if}}")[0];
    $empty = $parser->parse('{{#if pilihan == ""}}x{{/if}}')[0];

    expect($double->operator)->toBe('==')
        ->and($double->literal)->toBe('ya')
        ->and($single->operator)->toBe('!=')
        ->and($single->literal)->toBe('ya')
        ->and($empty->literal)->toBe('');
});

it('mengurai blok bersarang', function () {
    $nodes = (new TemplateParser)->parse('{{#if a}}1{{#if b}}2{{else}}3{{/if}}4{{/if}}');

    expect($nodes)->toHaveCount(1)
        ->and($nodes[0]->then)->toHaveCount(3)
        ->and($nodes[0]->then[1])->toBeInstanceOf(IfNode::class)
        ->and($nodes[0]->then[1]->else[0]->text)->toBe('3');
});

it('mengumpulkan kunci unik dari placeholder dan kondisi', function () {
    $parser = new TemplateParser;
    $nodes = $parser->parse('{{ a }} {{#if b}}{{ a }}{{ c }}{{else}}{{ d }}{{/if}} {{#if e == "x"}}{{ f }}{{/if}}');

    expect($parser->variables($nodes))->toBe(['a', 'b', 'c', 'd', 'e', 'f']);
});

it('menolak sintaks yang tidak valid', function (string $template) {
    expect(fn () => (new TemplateParser)->parse($template))->toThrow(TemplateSyntaxException::class);
})->with([
    'blok tidak ditutup' => '{{#if a}}x',
    'penutup tanpa pembuka' => 'x{{/if}}',
    'else tanpa if' => 'x{{else}}y',
    'else ganda' => '{{#if a}}x{{else}}y{{else}}z{{/if}}',
    'huruf besar pada key' => '{{ Nama }}',
    'pemanggilan fungsi' => '{{ strtoupper(nama) }}',
    'sintaks PHP' => '{{ $nama }}',
    'tanda buka tanpa tutup' => 'Halo {{ nama',
    'tanda tutup tanpa buka' => 'Halo nama }}',
    'operator tidak dikenal' => '{{#if a > "1"}}x{{/if}}',
    'perbandingan tanpa tanda kutip' => '{{#if a == ya}}x{{/if}}',
]);
