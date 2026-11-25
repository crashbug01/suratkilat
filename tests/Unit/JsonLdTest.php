<?php

declare(strict_types=1);

use App\Services\Seo\JsonLd;

it('menyusun BreadcrumbList dengan posisi berurutan dan item terakhir tanpa url', function () {
    $data = (new JsonLd)->breadcrumbs([
        ['name' => 'Beranda', 'url' => 'https://suratkilat.example/'],
        ['name' => 'Surat Izin', 'url' => 'https://suratkilat.example/kategori/surat-izin'],
        ['name' => 'Surat Izin Sakit'],
    ]);

    expect($data['@context'])->toBe('https://schema.org')
        ->and($data['@type'])->toBe('BreadcrumbList')
        ->and($data['itemListElement'])->toHaveCount(3)
        ->and($data['itemListElement'][0]['position'])->toBe(1)
        ->and($data['itemListElement'][2]['position'])->toBe(3)
        ->and($data['itemListElement'][1]['item'])->toBe('https://suratkilat.example/kategori/surat-izin')
        ->and(isset($data['itemListElement'][2]['item']))->toBeFalse();
});

it('menyusun FAQPage dari daftar pertanyaan', function () {
    $data = (new JsonLd)->faqPage([
        ['question' => 'Apakah gratis?', 'answer' => 'Ya, gratis.'],
        ['question' => 'Perlu daftar?', 'answer' => 'Tidak perlu.'],
    ]);

    expect($data['@type'])->toBe('FAQPage')
        ->and($data['mainEntity'])->toHaveCount(2)
        ->and($data['mainEntity'][0]['@type'])->toBe('Question')
        ->and($data['mainEntity'][0]['name'])->toBe('Apakah gratis?')
        ->and($data['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Ya, gratis.');
});

it('menyusun WebApplication gratis berbahasa Indonesia', function () {
    $data = (new JsonLd)->webApplication('Surat Izin Sakit', 'https://suratkilat.example/surat-izin-sakit', 'Buat surat izin sakit.');

    expect($data['@type'])->toBe('WebApplication')
        ->and($data['inLanguage'])->toBe('id')
        ->and($data['offers']['price'])->toBe('0')
        ->and($data['offers']['priceCurrency'])->toBe('IDR')
        ->and($data['isAccessibleForFree'])->toBeTrue();
});

it('menyusun WebSite', function () {
    $data = (new JsonLd)->webSite('SuratKilat', 'https://suratkilat.example/', 'Pembuat surat.');

    expect($data['@type'])->toBe('WebSite')
        ->and($data['url'])->toBe('https://suratkilat.example/');
});

it('meng-encode JSON yang aman di dalam tag script', function () {
    $json = JsonLd::encode(['name' => 'Uji </script><script>alert(1)</script> & "kutip" \'apostrof\'', 'huruf' => 'é ñ']);

    expect($json)->not->toContain('</script>')
        ->and($json)->not->toContain('<script>')
        ->and($json)->toContain('\u003C/script\u003E')
        ->and($json)->toContain('é ñ')
        ->and(json_decode($json, true)['name'])->toBe('Uji </script><script>alert(1)</script> & "kutip" \'apostrof\'');
});

it('tidak meng-escape garis miring pada URL', function () {
    expect(JsonLd::encode(['url' => 'https://suratkilat.example/surat-izin-sakit']))->toContain('https://suratkilat.example/surat-izin-sakit');
});
