<x-layouts.app
    :title="$category->name.': Contoh dan Pembuat Surat Online Gratis'"
    :description="$category->description"
>
    <x-slot:head>
        @foreach ($structuredData as $data)
            <x-json-ld :data="$data" />
        @endforeach
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
        <x-breadcrumb :items="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => $category->name],
        ]" />

        <h1 class="mt-2 text-3xl font-bold tracking-tight text-primary sm:text-4xl">{{ $category->name }}</h1>

        @if ($category->description)
            <p class="mt-3 max-w-prose text-base-content/80">{{ $category->description }}</p>
        @endif

        @if ($letterTypes->isEmpty())
            <p class="mt-8 rounded-box border border-base-300 p-6">
                Belum ada surat di kategori ini. Silakan lihat
                <a class="link link-primary" href="{{ route('home') }}#katalog">katalog surat lainnya</a>.
            </p>
        @else
            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($letterTypes as $type)
                    <li>
                        <a href="{{ route('letter.show', $type) }}"
                           class="block h-full rounded-box border border-base-300 p-5 transition hover:border-primary focus-visible:outline-2 focus-visible:outline-primary">
                            <h2 class="text-lg font-semibold text-primary">{{ $type->title }}</h2>
                            @if ($type->intro)
                                <p class="mt-2 line-clamp-3 text-sm text-base-content/80">{{ $type->intro }}</p>
                            @endif
                            <span class="mt-4 inline-block text-sm font-medium text-secondary">Buat surat</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
