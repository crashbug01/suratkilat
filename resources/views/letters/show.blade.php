<x-layouts.app
    :title="$letterType->meta_title ?: $letterType->title"
    :description="$letterType->meta_description"
>
    <x-slot:head>
        @foreach ($structuredData as $data)
            <x-json-ld :data="$data" />
        @endforeach
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
        <x-breadcrumb :items="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => $letterType->category->name, 'url' => route('category.show', $letterType->category)],
            ['label' => $letterType->title],
        ]" />

        <h1 class="mt-2 text-3xl font-bold tracking-tight text-primary sm:text-4xl">{{ $letterType->title }}</h1>

        @if ($letterType->intro)
            <p class="mt-3 max-w-prose text-base-content/80">{{ $letterType->intro }}</p>
        @endif

        {{-- Galat dari endpoint PDF (UC-06 alur alternatif); galat per field tampil di formulir. --}}
        @if (session('pdf_error'))
            <div class="alert alert-error mt-6" role="alert">
                <span>{{ session('pdf_error') }}</span>
            </div>
        @elseif ($errors->any())
            <div class="alert alert-warning mt-6" role="alert">
                <span>Surat belum dapat diunduh karena ada isian yang perlu diperbaiki. Periksa kolom yang ditandai.</span>
            </div>
        @endif

        {{-- Alat di atas, artikel di bawah (PRD 8). --}}
        <div class="mt-8">
            <livewire:letter-generator :letter-type="$letterType" />
        </div>

        {{-- Iklan hanya di sela konten, di bawah alat (tidak pernah di formulir, pratinjau, atau PDF). --}}
        <x-ad-slot />

        {{-- Contoh hasil dari data fiktif (format_options['example']); dirender dengan renderer yang sama. --}}
        @if ($exampleLetter)
            <section class="mt-12" aria-labelledby="judul-contoh">
                <h2 id="judul-contoh" class="text-2xl font-bold text-primary">Contoh {{ \Illuminate\Support\Str::lower($letterType->title) }}</h2>
                <p class="mt-2 max-w-prose text-base-content/80">
                    Berikut contoh hasil surat dengan data fiktif. Semua isinya dapat Anda ubah lewat formulir di atas.
                </p>
                <div class="mt-4 max-w-2xl">
                    <x-letter-document :letter="$exampleLetter" class="paper p-6 text-[13px] leading-relaxed sm:p-10" />
                </div>
            </section>
        @endif

        {{-- Panduan (Markdown aman: HTML mentah dibuang, tautan tidak aman ditolak). --}}
        @if ($letterType->guide_content)
            <section class="prose mt-12 max-w-3xl" aria-labelledby="judul-panduan">
                <h2 id="judul-panduan">Panduan menulis {{ \Illuminate\Support\Str::lower($letterType->title) }}</h2>
                {!! \Illuminate\Support\Str::markdown($letterType->guide_content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </section>
        @endif

        @if ($letterType->faqs->isNotEmpty())
            <section class="mt-12 max-w-3xl" aria-labelledby="judul-faq">
                <h2 id="judul-faq" class="text-2xl font-bold text-primary">Pertanyaan yang sering diajukan</h2>
                <div class="mt-4 space-y-2">
                    @foreach ($letterType->faqs as $faq)
                        <details class="collapse collapse-arrow border border-base-300 bg-base-100">
                            <summary class="collapse-title min-h-11 font-medium">{{ $faq->question }}</summary>
                            <div class="collapse-content text-sm">
                                <p>{{ $faq->answer }}</p>
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        <x-related-letters :letters="$relatedLetters" />
    </div>
</x-layouts.app>
