<?php

declare(strict_types=1);

use App\Services\Letter\Exceptions\TemplateSyntaxException;
use App\Services\Letter\LetterRenderer;

function rendererSchema(): array
{
    return ['fields' => [
        ['key' => 'kota', 'label' => 'Kota', 'type' => 'text', 'rules' => 'required'],
        ['key' => 'tanggal_surat', 'label' => 'Tanggal surat', 'type' => 'date', 'rules' => 'required'],
        ['key' => 'nama', 'label' => 'Nama lengkap', 'type' => 'text', 'rules' => 'required'],
        ['key' => 'jabatan', 'label' => 'Jabatan', 'type' => 'text'],
        ['key' => 'tujuan', 'label' => 'Tujuan', 'type' => 'text'],
        ['key' => 'tanggal_izin', 'label' => 'Tanggal izin', 'type' => 'date'],
        ['key' => 'dokter', 'label' => 'Surat dokter', 'type' => 'select', 'options' => ['ya' => 'Ada, dilampirkan', 'tidak' => 'Tidak ada']],
        ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'textarea'],
        ['key' => 'nomor', 'label' => 'Nomor', 'type' => 'text'],
    ]];
}

function rendererData(array $override = []): array
{
    return $override + [
        'kota' => 'Bandung',
        'tanggal_surat' => '2026-11-18',
        'nama' => 'Rina Maharani',
    ];
}

it('menyusun struktur surat baku', function () {
    $letter = (new LetterRenderer)->render(
        rendererSchema(),
        "Saya {{ nama }}.\n\nTerima kasih.",
        ['recipient' => ['Yth. {{ tujuan }}', 'di tempat'], 'show_perihal' => true, 'perihal' => 'Izin'],
        rendererData(['tujuan' => 'Kepala Sekolah']),
    );

    expect($letter->placeDate)->toBe('Bandung, 18 November 2026')
        ->and($letter->recipient)->toBe(['Yth. Kepala Sekolah', 'di tempat'])
        ->and($letter->perihal)->toBe('Izin')
        ->and($letter->nomor)->toBeNull()
        ->and($letter->lampiran)->toBeNull()
        ->and($letter->salutation)->toBe('Dengan hormat,')
        ->and($letter->paragraphs)->toBe(['Saya Rina Maharani.', 'Terima kasih.'])
        ->and($letter->closing)->toBe('Hormat saya,')
        ->and($letter->signerName)->toBe('Rina Maharani');
});

it('menampilkan nomor dan lampiran hanya bila diaktifkan', function () {
    $renderer = new LetterRenderer;
    $data = rendererData(['nomor' => '012/SK/XI/2026']);

    $off = $renderer->render(rendererSchema(), 'x', [], $data);
    $on = $renderer->render(rendererSchema(), 'x', ['show_nomor' => true, 'show_lampiran' => true, 'lampiran' => '1 berkas'], $data);

    expect($off->nomor)->toBeNull()
        ->and($on->nomor)->toBe('012/SK/XI/2026')
        ->and($on->lampiran)->toBe('1 berkas');
});

it('membuang baris alamat yang kosong', function () {
    $letter = (new LetterRenderer)->render(
        rendererSchema(),
        'x',
        ['recipient' => ['Yth. {{ jabatan }}', '{{ tujuan }}', 'di tempat']],
        rendererData(['jabatan' => 'Kepala Sekolah']),
    );

    expect($letter->recipient)->toBe(['Yth. Kepala Sekolah', 'di tempat']);
});

it('menampilkan blok kondisi hanya bila field terisi', function () {
    $renderer = new LetterRenderer;
    $template = 'Saya {{ nama }}{{#if jabatan}}, {{ jabatan }}{{/if}}.';

    $with = $renderer->render(rendererSchema(), $template, [], rendererData(['jabatan' => 'staf']));
    $without = $renderer->render(rendererSchema(), $template, [], rendererData());
    $blank = $renderer->render(rendererSchema(), $template, [], rendererData(['jabatan' => '   ']));

    expect($with->paragraphs)->toBe(['Saya Rina Maharani, staf.'])
        ->and($without->paragraphs)->toBe(['Saya Rina Maharani.'])
        ->and($blank->paragraphs)->toBe(['Saya Rina Maharani.']);
});

it('mendukung cabang else dan blok bersarang', function () {
    $renderer = new LetterRenderer;
    $template = '{{#if jabatan}}A{{#if tujuan}}B{{else}}C{{/if}}{{else}}D{{/if}}';

    expect($renderer->render(rendererSchema(), $template, [], rendererData(['jabatan' => 'x', 'tujuan' => 'y']))->paragraphs)->toBe(['AB'])
        ->and($renderer->render(rendererSchema(), $template, [], rendererData(['jabatan' => 'x']))->paragraphs)->toBe(['AC'])
        ->and($renderer->render(rendererSchema(), $template, [], rendererData())->paragraphs)->toBe(['D']);
});

it('membandingkan nilai pilihan dan menampilkan labelnya', function () {
    $renderer = new LetterRenderer;
    $template = '{{#if dokter == "ya"}}Lampiran ada.{{/if}}{{#if dokter != "ya"}}Tanpa lampiran.{{/if}} ({{ dokter }})';

    $ya = $renderer->render(rendererSchema(), $template, [], rendererData(['dokter' => 'ya']));
    $tidak = $renderer->render(rendererSchema(), $template, [], rendererData(['dokter' => 'tidak']));

    expect($ya->paragraphs)->toBe(['Lampiran ada. (Ada, dilampirkan)'])
        ->and($tidak->paragraphs)->toBe(['Tanpa lampiran. (Tidak ada)']);
});

it('mengabaikan pilihan di luar daftar', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), '{{#if dokter}}terisi{{else}}kosong{{/if}}', [], rendererData(['dokter' => 'sembarang']));

    expect($letter->paragraphs)->toBe(['kosong']);
});

it('memformat field tanggal dalam bahasa Indonesia', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), 'Izin pada {{ tanggal_izin }}.', [], rendererData(['tanggal_izin' => '2026-12-01']));

    expect($letter->paragraphs)->toBe(['Izin pada 1 Desember 2026.']);
});

it('mengabaikan tanggal yang tidak valid', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), '{{#if tanggal_izin}}ada{{else}}kosong{{/if}}', [], rendererData(['tanggal_izin' => '2026-02-30']));

    expect($letter->paragraphs)->toBe(['kosong']);
});

it('menandai field wajib yang kosong hanya pada mode pratinjau', function () {
    $renderer = new LetterRenderer;
    $template = 'Saya {{ nama }}, jabatan {{ jabatan }}.';

    $preview = $renderer->render(rendererSchema(), $template, [], [], preview: true);
    $final = $renderer->render(rendererSchema(), $template, [], [], preview: false);

    expect($preview->paragraphs)->toBe(['Saya [Nama lengkap], jabatan .'])
        ->and($preview->placeDate)->toBe('[Kota], [Tanggal surat]')
        ->and($preview->signerName)->toBe('[Nama lengkap]')
        ->and($final->paragraphs)->toBe(['Saya , jabatan .'])
        ->and($final->placeDate)->toBe('');
});

it('tidak menafsirkan ulang sintaks template yang diketik pengguna', function () {
    $malicious = '{{#if nama}}x{{/if}} {{ kota }} {{ strtoupper(nama) }}';
    $letter = (new LetterRenderer)->render(rendererSchema(), 'Saya {{ nama }}.', [], rendererData(['nama' => $malicious]));

    expect($letter->paragraphs)->toBe(['Saya '.$malicious.'.']);
});

it('tidak meng-escape HTML karena escape dilakukan oleh Blade', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), 'Saya {{ nama }}.', [], rendererData(['nama' => '<b>Rina</b> & "Dewi"']));

    expect($letter->paragraphs)->toBe(['Saya <b>Rina</b> & "Dewi".']);
});

it('membuang karakter kontrol dan merapikan spasi', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), 'Saya {{ nama }}.', [], rendererData(['nama' => "Rina\x00  \t Maharani\x07"]));

    expect($letter->paragraphs)->toBe(['Saya Rina Maharani.']);
});

it('menganggap baris tunggal template sebagai lanjutan dan baris kosong sebagai paragraf baru', function () {
    $template = "Kalimat pertama\nlanjutan kalimat.\n\n\n\nParagraf kedua.\n";
    $letter = (new LetterRenderer)->render(rendererSchema(), $template, [], rendererData());

    expect($letter->paragraphs)->toBe(['Kalimat pertama lanjutan kalimat.', 'Paragraf kedua.']);
});

it('mempertahankan baris baru pada isian textarea', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), 'Catatan: {{ catatan }}', [], rendererData(['catatan' => "baris satu\r\nbaris dua"]));

    expect($letter->paragraphs)->toBe(["Catatan: baris satu\nbaris dua"]);
});

it('mengabaikan placeholder yang tidak ada di skema', function () {
    $letter = (new LetterRenderer)->render(rendererSchema(), 'a{{ tidak_ada }}b', [], rendererData());

    expect($letter->paragraphs)->toBe(['ab']);
});

it('melempar galat bila template salah sintaks', function () {
    expect(fn () => (new LetterRenderer)->render(rendererSchema(), '{{#if nama}}x', [], rendererData()))
        ->toThrow(TemplateSyntaxException::class);
});

it('mendeteksi kunci yang dipakai tetapi tidak didefinisikan', function () {
    $renderer = new LetterRenderer;

    $missing = $renderer->undefinedKeys(
        rendererSchema(),
        '{{ nama }} {{#if hantu}}{{ siluman }}{{/if}}',
        ['recipient' => ['Yth. {{ tujuan }}', '{{ gaib }}'], 'perihal' => '{{ hantu }}', 'signer' => '{{ nama }}'],
    );
    $none = $renderer->undefinedKeys(rendererSchema(), '{{ nama }}', []);

    expect($missing)->toBe(['hantu', 'siluman', 'gaib'])
        ->and($none)->toBe([]);
});

it('menganggap field tempat dan tanggal yang tidak ada di skema sebagai kunci tidak terdefinisi', function () {
    $schema = ['fields' => [['key' => 'nama', 'label' => 'Nama', 'type' => 'text']]];

    expect((new LetterRenderer)->undefinedKeys($schema, '{{ nama }}', []))->toBe(['kota', 'tanggal_surat']);
});

it('menghasilkan teks polos lengkap untuk fitur salin', function () {
    $letter = (new LetterRenderer)->render(
        rendererSchema(),
        "Saya {{ nama }}.\n\nTerima kasih.",
        ['recipient' => ['Yth. {{ tujuan }}', 'di tempat'], 'show_perihal' => true, 'perihal' => 'Izin'],
        rendererData(['tujuan' => 'Kepala Sekolah']),
    );

    $expected = implode("\n", [
        'Bandung, 18 November 2026',
        '',
        'Hal: Izin',
        '',
        'Yth. Kepala Sekolah',
        'di tempat',
        '',
        'Dengan hormat,',
        '',
        'Saya Rina Maharani.',
        '',
        'Terima kasih.',
        '',
        'Hormat saya,',
        '',
        '',
        'Rina Maharani',
    ]);

    expect($letter->toText())->toBe($expected);
});
