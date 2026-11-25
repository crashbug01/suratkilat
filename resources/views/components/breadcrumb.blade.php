@props(['items'])
{{-- $items: daftar ['label' => ..., 'url' => ...]; item terakhir (halaman ini) tanpa tautan. --}}
<nav aria-label="Breadcrumb" class="breadcrumbs text-sm">
    <ul>
        @foreach ($items as $item)
            <li>
                @if (! $loop->last && isset($item['url']))
                    <a href="{{ $item['url'] }}" class="inline-flex min-h-11 items-center">{{ $item['label'] }}</a>
                @else
                    <span aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
