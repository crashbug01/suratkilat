@props(['letters'])
{{-- Tautan internal antarsurat (PRD 11.1): teks tautan memakai judul surat yang deskriptif. --}}
@if ($letters->isNotEmpty())
    <section class="mt-12" aria-labelledby="judul-terkait">
        <h2 id="judul-terkait" class="text-2xl font-bold text-primary">Surat lain yang mungkin Anda perlukan</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($letters as $related)
                <li>
                    <a href="{{ route('letter.show', $related) }}"
                       class="block h-full rounded-box border border-base-300 p-4 transition hover:border-primary focus-visible:outline-2 focus-visible:outline-primary">
                        <span class="font-semibold text-primary">{{ $related->title }}</span>
                        @if ($related->intro)
                            <span class="mt-1 block text-sm text-base-content/70">{{ \Illuminate\Support\Str::limit($related->intro, 90) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
