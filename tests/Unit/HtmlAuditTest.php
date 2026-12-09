<?php

declare(strict_types=1);

use Tests\Support\HtmlAudit;

function goodPage(string $body = ''): string
{
    return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Uji</title></head>'
        .'<body><a href="#konten">Lewati ke konten</a><header><nav aria-label="Utama"><a href="/">Beranda</a></nav></header>'
        .'<main id="konten"><h1>Judul</h1>'.$body.'</main></body></html>';
}

it('meloloskan halaman yang benar', function () {
    $html = goodPage('<h2>Bagian</h2><form><label for="nama">Nama</label><input id="nama" name="nama"><button type="submit">Kirim</button></form>');

    expect(HtmlAudit::issues($html))->toBe([]);
});

it('mendeteksi lang, title, dan viewport yang hilang', function () {
    $issues = HtmlAudit::issues('<html><head></head><body><main><h1>x</h1></main></body></html>');

    expect(implode("\n", $issues))->toContain('lang')
        ->and(implode("\n", $issues))->toContain('<title>')
        ->and(implode("\n", $issues))->toContain('viewport');
});

it('mendeteksi viewport yang melarang zoom', function () {
    $html = str_replace('width=device-width, initial-scale=1', 'width=device-width, user-scalable=no', goodPage());

    expect(implode("\n", HtmlAudit::issues($html)))->toContain('zoom');
});

it('mendeteksi jumlah h1 yang salah dan heading yang melompat', function () {
    $two = goodPage('<h1>Kedua</h1>');
    $jump = goodPage('<h3>Lompat</h3>');

    expect(implode("\n", HtmlAudit::issues($two)))->toContain('tepat satu <h1>')
        ->and(implode("\n", HtmlAudit::issues($jump)))->toContain('melompat dari h1 ke h3');
});

it('mengizinkan heading turun kembali ke level yang lebih tinggi', function () {
    expect(HtmlAudit::issues(goodPage('<h2>A</h2><h3>B</h3><h2>C</h2>')))->toBe([]);
});

it('mendeteksi ID ganda dan rujukan ARIA yang patah', function () {
    $html = goodPage('<div id="a"></div><div id="a"></div><button aria-controls="tidak-ada">Tombol</button>');
    $text = implode("\n", HtmlAudit::issues($html));

    expect($text)->toContain('ID ganda: a')
        ->and($text)->toContain('aria-controls="tidak-ada"');
});

it('mendeteksi kontrol formulir tanpa label tetapi menerima aria-label', function () {
    $bad = goodPage('<input id="x" name="x"><select name="s"></select><textarea name="t"></textarea>');
    $good = goodPage('<input id="x" name="x" aria-label="X"><input type="hidden" name="_token" value="1">');

    expect(count(HtmlAudit::issues($bad)))->toBe(3)
        ->and(HtmlAudit::issues($good))->toBe([]);
});

it('mendeteksi tombol dan tautan tanpa nama', function () {
    $html = goodPage('<button></button><a href="/x"></a><a>teks tanpa href</a>');
    $text = implode("\n", HtmlAudit::issues($html));

    expect($text)->toContain('Tombol tanpa teks')
        ->and($text)->toContain('Tautan tanpa teks')
        ->and($text)->toContain('tanpa href');
});

it('menerima tombol bernama lewat aria-label', function () {
    expect(HtmlAudit::issues(goodPage('<button aria-label="Tutup"><svg></svg></button>')))->toBe([]);
});

it('mendeteksi gambar tanpa alt dan tabindex positif', function () {
    $text = implode("\n", HtmlAudit::issues(goodPage('<img src="a.png"><div tabindex="3"></div>')));

    expect($text)->toContain('Gambar tanpa atribut alt')
        ->and($text)->toContain('tabindex positif');
});

it('mewajibkan aria-label pada nav bila ada lebih dari satu', function () {
    $html = goodPage('<nav><a href="/a">A</a></nav>');

    expect(implode("\n", HtmlAudit::issues($html)))->toContain('tanpa aria-label');
});

it('mendeteksi skip link dan landmark main yang rusak', function () {
    $html = '<html lang="id"><head><title>x</title><meta name="viewport" content="width=device-width"></head><body><h1>x</h1></body></html>';
    $text = implode("\n", HtmlAudit::issues($html));

    expect($text)->toContain('landmark <main>')
        ->and($text)->toContain('Lewati ke konten');
});
