<?php

declare(strict_types=1);

use App\Services\Letter\LetterRenderer;
use App\Services\Letter\RenderedLetter;

function layoutSchema(): array
{
    return ['fields' => [
        ['key' => 'kota', 'label' => 'Kota', 'type' => 'text', 'rules' => 'required'],
        ['key' => 'tanggal_surat', 'label' => 'Tanggal surat', 'type' => 'date', 'rules' => 'required'],
        ['key' => 'nama', 'label' => 'Nama', 'type' => 'text', 'rules' => 'required'],
        ['key' => 'alamat', 'label' => 'Alamat', 'type' => 'text'],
        ['key' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text'],
        ['key' => 'penerima', 'label' => 'Penerima', 'type' => 'text'],
        ['key' => 'rt', 'label' => 'RT', 'type' => 'text'],
        ['key' => 'rw_nama', 'label' => 'Nama RW', 'type' => 'text'],
    ]];
}

function layoutData(array $override = []): array
{
    return $override + ['kota' => 'Bandung', 'tanggal_surat' => '2026-11-18', 'nama' => 'Rina Maharani', 'alamat' => 'Jl. Mawar No. 3'];
}

it('memaksa baris baru dengan garis miring terbalik di akhir baris', function () {
    $template = "Nama: {{ nama }}\\\nAlamat: {{ alamat }}";
    $letter = (new LetterRenderer)->render(layoutSchema(), $template, [], layoutData());

    expect($letter->paragraphs)->toBe(["Nama: Rina Maharani\nAlamat: Jl. Mawar No. 3"]);
});

it('menjaga pemisah paragraf walau baris terakhir berakhir dengan garis miring terbalik', function () {
    $template = "Baris satu\\\nBaris dua\\\n\n\nParagraf kedua.";
    $letter = (new LetterRenderer)->render(layoutSchema(), $template, [], layoutData());

    expect($letter->paragraphs)->toBe(["Baris satu\nBaris dua", 'Paragraf kedua.']);
});

it('mendukung baris baru paksa di dalam blok kondisi', function () {
    $template = "Nama: {{ nama }}{{#if pekerjaan}}\\\nPekerjaan: {{ pekerjaan }}{{/if}}";
    $renderer = new LetterRenderer;

    $with = $renderer->render(layoutSchema(), $template, [], layoutData(['pekerjaan' => 'Guru']));
    $without = $renderer->render(layoutSchema(), $template, [], layoutData());

    expect($with->paragraphs)->toBe(["Nama: Rina Maharani\nPekerjaan: Guru"])
        ->and($without->paragraphs)->toBe(['Nama: Rina Maharani']);
});

it('tetap menganggap baris tunggal biasa sebagai lanjutan kalimat', function () {
    $letter = (new LetterRenderer)->render(layoutSchema(), "Satu\ndua\n\nTiga", [], layoutData());

    expect($letter->paragraphs)->toBe(['Satu dua', 'Tiga']);
});

it('mengenali blok daftar Label: nilai', function () {
    $rows = RenderedLetter::keyValueRows("Nama: Rina\nTempat, tanggal lahir: Bandung, 1 Januari 2000\nNo. HP: 0812");

    expect($rows)->toBe([
        ['Nama', 'Rina'],
        ['Tempat, tanggal lahir', 'Bandung, 1 Januari 2000'],
        ['No. HP', '0812'],
    ]);
});

it('hanya mengenali daftar bila semua baris berbentuk Label: nilai dan minimal dua baris', function (string $paragraph) {
    expect(RenderedLetter::keyValueRows($paragraph))->toBeNull();
})->with([
    'satu baris' => 'Nama: Rina',
    'ada baris biasa' => "Nama: Rina\nini kalimat biasa",
    'label berisi angka' => "1: satu\n2: dua",
    'label terlalu panjang' => "Ini adalah label yang jauh terlalu panjang untuk dianggap: x\nNama: Rina",
    'tanpa titik dua' => "Baris satu\nBaris dua",
]);

it('mengambil nilai pertama setelah titik dua pertama', function () {
    $rows = RenderedLetter::keyValueRows("Alamat: Jl. Mawar: Blok A\nNama: Rina");

    expect($rows[0])->toBe(['Alamat', 'Jl. Mawar: Blok A']);
});

it('mengatur judul, nomor, tanggal di bawah, dan penanda tangan kedua', function () {
    $options = [
        'title' => 'SURAT KUASA',
        'show_nomor' => true,
        'nomor' => '012/{{ rt }}/XI/2026',
        'salutation' => '',
        'date_position' => 'bottom',
        'closing' => 'Ketua RT {{ rt }},',
        'signer' => '{{ nama }}',
        'cosigner_closing' => '{{#if rw_nama}}Mengetahui,{{/if}}',
        'cosigner_name' => '{{ rw_nama }}',
    ];
    $letter = (new LetterRenderer)->render(layoutSchema(), 'Isi surat.', $options, layoutData(['rt' => '05', 'rw_nama' => 'Budi Santoso']));

    expect($letter->title)->toBe('SURAT KUASA')
        ->and($letter->nomor)->toBe('012/05/XI/2026')
        ->and($letter->salutation)->toBe('')
        ->and($letter->dateAtBottom)->toBeTrue()
        ->and($letter->closing)->toBe('Ketua RT 05,')
        ->and($letter->cosignerClosing)->toBe('Mengetahui,')
        ->and($letter->cosignerName)->toBe('Budi Santoso');
});

it('tidak memunculkan penanda tangan kedua bila template-nya kosong', function () {
    $options = ['cosigner_closing' => '{{#if rw_nama}}Mengetahui,{{/if}}', 'cosigner_name' => '{{ rw_nama }}'];
    $letter = (new LetterRenderer)->render(layoutSchema(), 'Isi.', $options, layoutData());

    expect($letter->cosignerClosing)->toBeNull()
        ->and($letter->cosignerName)->toBeNull();
});

it('mendeteksi kunci tidak terdefinisi pada judul, penutup, dan penanda tangan kedua', function () {
    $options = ['title' => '{{ hantu }}', 'closing' => '{{ siluman }}', 'cosigner_name' => '{{ gaib }}'];

    expect((new LetterRenderer)->undefinedKeys(layoutSchema(), 'x', $options))->toBe(['hantu', 'siluman', 'gaib']);
});

it('menyusun teks salin untuk surat berjudul dengan daftar rata, tanggal di bawah, dan dua penanda tangan', function () {
    $options = [
        'title' => 'SURAT PERNYATAAN',
        'salutation' => '',
        'date_position' => 'bottom',
        'closing' => 'Yang membuat pernyataan,',
        'cosigner_closing' => 'Saksi,',
        'cosigner_name' => 'Budi',
    ];
    $template = "Yang bertanda tangan di bawah ini:\n\nNama: {{ nama }}\\\nAlamat: {{ alamat }}\n\nMenyatakan hal yang benar.";
    $letter = (new LetterRenderer)->render(layoutSchema(), $template, $options, layoutData());

    $expected = implode("\n", [
        'SURAT PERNYATAAN',
        '',
        'Yang bertanda tangan di bawah ini:',
        '',
        'Nama   : Rina Maharani',
        'Alamat : Jl. Mawar No. 3',
        '',
        'Menyatakan hal yang benar.',
        '',
        'Bandung, 18 November 2026',
        '',
        'Saksi,',
        '',
        '',
        'Budi',
        '',
        'Yang membuat pernyataan,',
        '',
        '',
        'Rina Maharani',
    ]);

    expect($letter->toText())->toBe($expected);
});

it('menampilkan nomor di bawah judul pada teks salin dan bukan di baris Hal', function () {
    $options = ['title' => 'SURAT KETERANGAN', 'show_nomor' => true, 'nomor' => '07/RT/2026', 'salutation' => ''];
    $text = (new LetterRenderer)->render(layoutSchema(), 'Isi.', $options, layoutData())->toText();

    expect($text)->toContain("SURAT KETERANGAN\n\nBandung, 18 November 2026\n\nNomor: 07/RT/2026");
});

it('tetap kompatibel dengan struktur surat lama tanpa opsi baru', function () {
    $letter = (new LetterRenderer)->render(layoutSchema(), 'Isi.', [], layoutData());

    expect($letter->title)->toBeNull()
        ->and($letter->dateAtBottom)->toBeFalse()
        ->and($letter->cosignerClosing)->toBeNull()
        ->and($letter->closing)->toBe('Hormat saya,');
});
