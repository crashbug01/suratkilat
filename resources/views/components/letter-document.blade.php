@props(['letter'])
{{--
    Tampilan HTML (pratinjau) dari RenderedLetter. Teks di-escape oleh Blade.
    Struktur mengikuti template PDF (resources/views/pdf/letter.blade.php): judul, tanggal di atas
    atau di bawah, Nomor/Lampiran/Hal, tujuan, salam, isi (daftar "Label: nilai" menjadi tabel),
    lalu satu atau dua penanda tangan. Gaya kertas ada di kelas .paper (resources/css/app.css).
--}}
@php
    $metaRows = array_filter([
        'Nomor' => $letter->title ? null : $letter->nomor,
        'Lampiran' => $letter->lampiran,
        'Hal' => $letter->perihal,
    ], fn ($value) => $value !== null && $value !== '');
    $hasCosigner = $letter->cosignerClosing !== null || $letter->cosignerName !== null;
    $dateBelow = $letter->dateAtBottom && $letter->placeDate !== '';
@endphp
<article {{ $attributes->class('letter') }}>
    @if ($letter->title)
        <p class="text-center font-bold underline {{ $letter->nomor ? '' : 'mb-4' }}">{{ $letter->title }}</p>
        @if ($letter->nomor)
            <p class="mb-4 text-center">Nomor: {{ $letter->nomor }}</p>
        @endif
    @endif

    @if (! $letter->dateAtBottom && $letter->placeDate !== '')
        <p class="text-right">{{ $letter->placeDate }}</p>
    @endif

    @if (count($metaRows) > 0)
        <table class="mt-3">
            @foreach ($metaRows as $metaLabel => $metaValue)
                <tr>
                    <td class="pr-2 align-top">{{ $metaLabel }}</td>
                    <td class="pr-2 align-top">:</td>
                    <td class="align-top">{{ $metaValue }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if (count($letter->recipient) > 0)
        <p class="mt-4">
            @foreach ($letter->recipient as $line)
                {{ $line }}@if (! $loop->last)<br>@endif
            @endforeach
        </p>
    @endif

    @if ($letter->salutation !== '')
        <p class="mt-4">{{ $letter->salutation }}</p>
    @endif

    @foreach ($letter->paragraphs as $paragraph)
        @php($rows = \App\Services\Letter\RenderedLetter::keyValueRows($paragraph))
        @if ($rows !== null)
            <table class="mt-3 ml-3">
                @foreach ($rows as $row)
                    <tr>
                        <td class="pr-3 align-top">{{ $row[0] }}</td>
                        <td class="pr-2 align-top">:</td>
                        <td class="align-top">{{ $row[1] }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="mt-3 text-justify" style="white-space: pre-line">{{ $paragraph }}</p>
        @endif
    @endforeach

    <div class="mt-6 grid grid-cols-2 gap-4 text-center">
        <div>
            @if ($hasCosigner)
                @if ($dateBelow)
                    <p>&nbsp;</p>
                @endif
                <p>{{ $letter->cosignerClosing }}</p>
                <div class="h-16"></div>
                <p class="font-bold underline">{{ $letter->cosignerName }}</p>
            @endif
        </div>
        <div>
            @if ($dateBelow)
                <p>{{ $letter->placeDate }}</p>
            @endif
            <p>{{ $letter->closing }}</p>
            <div class="h-16"></div>
            <p class="font-bold underline">{{ $letter->signerName }}</p>
        </div>
    </div>
</article>
