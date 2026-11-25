<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    /* Margin surat resmi: atas 2,5 cm, kanan 2,5 cm, bawah 2,5 cm, kiri 3 cm. */
    @page { margin: 2.5cm 2.5cm 2.5cm 3cm; }
    body { font-family: "{{ $fontFamily }}", serif; font-size: 12pt; line-height: 1.45; color: #000; margin: 0; }
    p { margin: 0 0 9pt 0; text-align: justify; }
    p.right { text-align: right; }
    p.center { text-align: center; margin-bottom: 14pt; }
    p.title { text-align: center; font-weight: bold; text-decoration: underline; font-size: 13pt; margin-bottom: 14pt; }
    p.title.tight { margin-bottom: 2pt; }
    table { border-collapse: collapse; }
    td { padding: 0; vertical-align: top; }
    table.meta { margin-bottom: 9pt; }
    table.meta td.k { width: 2.3cm; }
    table.meta td.c { width: 0.5cm; }
    table.kv { margin: 0 0 9pt 0.6cm; }
    table.kv td.label { width: 4.9cm; }
    table.kv td.colon { width: 0.5cm; }
    div.keep { page-break-inside: avoid; }
    table.sign { width: 100%; margin-top: 6pt; page-break-inside: avoid; }
    table.sign td { width: 50%; text-align: center; }
    div.gap { height: 2.3cm; }
    span.name { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>
@if ($letter->title)
    <p class="title{{ $letter->nomor ? ' tight' : '' }}">{{ $letter->title }}</p>
    @if ($letter->nomor)
        <p class="center">Nomor: {{ $letter->nomor }}</p>
    @endif
@endif

@if (! $letter->dateAtBottom && $letter->placeDate !== '')
    <p class="right">{{ $letter->placeDate }}</p>
@endif

@php
    $metaRows = array_filter([
        'Nomor' => $letter->title ? null : $letter->nomor,
        'Lampiran' => $letter->lampiran,
        'Hal' => $letter->perihal,
    ], fn ($value) => $value !== null && $value !== '');
@endphp
@if (count($metaRows) > 0)
    <table class="meta">
    @foreach ($metaRows as $metaLabel => $metaValue)
        <tr><td class="k">{{ $metaLabel }}</td><td class="c">:</td><td>{{ $metaValue }}</td></tr>
    @endforeach
    </table>
@endif

@if (count($letter->recipient) > 0)
    <p style="text-align: left">{!! implode('<br>', array_map('e', $letter->recipient)) !!}</p>
@endif

@if ($letter->salutation !== '')
    <p>{{ $letter->salutation }}</p>
@endif

@php
    $lastIndex = count($letter->paragraphs) - 1;
@endphp
@foreach ($letter->paragraphs as $index => $paragraph)
    @if ($index === $lastIndex)
        <div class="keep">
    @endif
    @php
        $rows = \App\Services\Letter\RenderedLetter::keyValueRows($paragraph);
    @endphp
    @if ($rows !== null)
        <table class="kv">
        @foreach ($rows as $row)
            <tr><td class="label">{{ $row[0] }}</td><td class="colon">:</td><td>{{ $row[1] }}</td></tr>
        @endforeach
        </table>
    @else
        <p>{!! nl2br(e($paragraph)) !!}</p>
    @endif
    {{-- Paragraf terakhir dan tanda tangan ditahan sepaket agar tanda tangan tidak sendirian di halaman baru. --}}
@endforeach

@php
    $hasCosigner = $letter->cosignerClosing !== null || $letter->cosignerName !== null;
@endphp
<table class="sign">
    <tr>
        <td>
        @if ($hasCosigner)
            @if ($letter->dateAtBottom && $letter->placeDate !== '')
                <div>&nbsp;</div>
            @endif
            <div>{{ $letter->cosignerClosing }}</div>
            <div class="gap"></div>
            <span class="name">{{ $letter->cosignerName }}</span>
        @endif
        </td>
        <td>
        @if ($letter->dateAtBottom && $letter->placeDate !== '')
            <div>{{ $letter->placeDate }}</div>
        @endif
            <div>{{ $letter->closing }}</div>
            <div class="gap"></div>
            <span class="name">{{ $letter->signerName }}</span>
        </td>
    </tr>
</table>
@if ($lastIndex >= 0)
    </div>
@endif
</body>
</html>
