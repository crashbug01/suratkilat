@php
    // Footer tampil juga di halaman galat; jangan sampai kegagalan database memperparahnya.
    try {
        $footerCategories = app(\App\Services\Performance\PageCache::class)->remember(
            'footer.categories',
            (int) config('performance.fragment_ttl'),
            fn () => \App\Models\LetterCategory::query()->orderBy('sort_order')->get(['name', 'slug']),
        );
    } catch (\Throwable) {
        $footerCategories = collect();
    }
@endphp
<footer class="border-t border-base-300 bg-base-200">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="flex flex-col gap-8 md:flex-row md:justify-between">
            <div class="max-w-sm">
                <x-logo class="text-primary" />
                <p class="mt-3 text-sm text-base-content/80">
                    Pembuat surat resmi dan semi-resmi berbahasa Indonesia. Gratis, tanpa daftar, dan isian Anda tidak disimpan di server.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-x-10 gap-y-6 text-sm sm:grid-cols-2">
                @if ($footerCategories->isNotEmpty())
                    <nav aria-label="Kategori surat">
                        <p class="font-semibold">Kategori surat</p>
                        <ul class="mt-1">
                            @foreach ($footerCategories as $footerCategory)
                                <li>
                                    <a class="link link-hover inline-flex min-h-11 items-center" href="{{ route('category.show', $footerCategory) }}">{{ $footerCategory->name }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <nav aria-label="Tentang situs">
                    <p class="font-semibold">Situs</p>
                    <ul class="mt-1">
                        <li><a class="link link-hover inline-flex min-h-11 items-center" href="{{ route('page.tentang') }}">Tentang</a></li>
                        <li><a class="link link-hover inline-flex min-h-11 items-center" href="{{ route('page.kontak') }}">Kontak</a></li>
                        <li><a class="link link-hover inline-flex min-h-11 items-center" href="{{ route('page.privacy') }}">Kebijakan privasi</a></li>
                        <li><a class="link link-hover inline-flex min-h-11 items-center" href="{{ route('page.terms') }}">Syarat penggunaan</a></li>
                        @if (config('site.cookie_banner'))
                            <li>
                                <button type="button" data-cookie-settings class="link link-hover inline-flex min-h-11 items-center">Pengaturan cookie</button>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>
        </div>
        <p class="mt-8 border-t border-base-300 pt-4 text-xs text-base-content/70">
            Surat di situs ini adalah contoh dan alat bantu, bukan nasihat hukum.
            &copy; {{ date('Y') }} {{ config('site.name') }}.
        </p>
    </div>
</footer>
