<x-layouts.app
    title="SuratKilat: Buat Surat Resmi Online, Gratis dan Siap Cetak"
    description="Isi formulir singkat, lihat suratnya terbentuk saat Anda mengetik, lalu unduh sebagai PDF A4. Gratis, tanpa daftar, dan data tidak disimpan di server."
>
    <x-slot:head>
        @foreach ($structuredData as $data)
            <x-json-ld :data="$data" />
        @endforeach
    </x-slot:head>

    <section class="bg-base-200">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 lg:grid-cols-2 lg:py-20">
            <div>
                <h1 class="text-4xl font-bold leading-tight tracking-tight text-primary sm:text-5xl">
                    Surat rapi, selesai dalam hitungan menit.
                </h1>
                <p class="mt-5 max-w-prose text-lg text-base-content/80">
                    Isi formulir singkat, suratnya terbentuk saat Anda mengetik, lalu unduh sebagai PDF A4.
                    Tanpa daftar, dan isian Anda tidak disimpan di server.
                </p>
                <div class="mt-8">
                    <a href="#katalog" class="btn btn-primary min-h-11 px-6">Pilih jenis surat</a>
                </div>
            </div>

            {{-- Ilustrasi: contoh surat dalam format baku Indonesia --}}
            <div class="paper mx-auto w-full max-w-sm p-6 text-[11px] leading-relaxed sm:text-xs" aria-hidden="true">
                <p class="text-right">Bandung, 18 November 2026</p>
                <p class="mt-4">Yth. Bapak/Ibu Wali Kelas VII-B<br>SMP Negeri 1 Bandung<br>di tempat</p>
                <p class="mt-4">Dengan hormat,</p>
                <p class="mt-2">
                    Saya yang bertanda tangan di bawah ini, orang tua dari Rina Maharani, memberitahukan
                    bahwa putri kami tidak dapat mengikuti pelajaran pada 18 November 2026 karena sakit.
                </p>
                <p class="mt-2">Demikian surat ini kami sampaikan. Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.</p>
                <div class="mt-6 w-32">
                    <p>Hormat saya,</p>
                    <div class="h-10"></div>
                    <p class="font-semibold underline">Dewi Maharani</p>
                </div>
            </div>
        </div>
    </section>

    <section id="katalog" class="mx-auto max-w-6xl scroll-mt-4 px-4 py-12">
        <h2 class="text-2xl font-bold text-primary">Katalog surat</h2>
        <p class="mt-2 max-w-prose text-base-content/80">
            Pilih kategori untuk melihat surat yang tersedia.
        </p>

        @if ($categories->isEmpty())
            <p class="mt-8 rounded-box border border-base-300 p-6">
                Katalog masih kosong. Jalankan <code>php artisan db:seed</code> untuk mengisi kategori.
            </p>
        @else
            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    @php($count = $category->letterTypes->count())
                    <li class="rounded-box border border-base-300 p-5">
                        <h3 class="text-lg font-semibold">
                            <a href="{{ route('category.show', $category) }}" class="link link-hover">{{ $category->name }}</a>
                        </h3>
                        @if ($category->description)
                            <p class="mt-2 text-sm text-base-content/80">{{ $category->description }}</p>
                        @endif

                        @if ($count > 0)
                            <ul class="mt-3">
                                @foreach ($category->letterTypes as $type)
                                    <li>
                                        <a href="{{ route('letter.show', $type) }}" class="link link-primary inline-flex min-h-11 items-center">
                                            {{ $type->title }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-2 text-sm font-medium text-secondary">{{ $count }} surat</p>
                        @else
                            <p class="mt-4 text-sm font-medium text-secondary">Surat pertama segera hadir</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    <section class="border-t border-base-300 bg-base-200" aria-labelledby="judul-cara-kerja">
        <div class="mx-auto max-w-6xl px-4 py-12">
            <h2 id="judul-cara-kerja" class="text-2xl font-bold text-primary">Cara membuat surat di SuratKilat</h2>
            <ol class="mt-6 grid gap-6 md:grid-cols-3">
                <li class="rounded-box bg-base-100 p-5">
                    <p class="text-sm font-semibold text-secondary">Langkah 1</p>
                    <h3 class="mt-1 text-lg font-semibold">Pilih jenis surat</h3>
                    <p class="mt-2 text-sm text-base-content/80">
                        Telusuri katalog menurut kategori: surat izin, surat pekerjaan dan magang, atau surat administrasi.
                        Setiap halaman dilengkapi panduan, contoh, dan jawaban atas pertanyaan yang sering diajukan.
                    </p>
                </li>
                <li class="rounded-box bg-base-100 p-5">
                    <p class="text-sm font-semibold text-secondary">Langkah 2</p>
                    <h3 class="mt-1 text-lg font-semibold">Isi formulir singkat</h3>
                    <p class="mt-2 text-sm text-base-content/80">
                        Surat tersusun langsung di pratinjau saat Anda mengetik, mengikuti format surat Indonesia:
                        tempat dan tanggal, tujuan, salam, isi, penutup, dan tanda tangan.
                    </p>
                </li>
                <li class="rounded-box bg-base-100 p-5">
                    <p class="text-sm font-semibold text-secondary">Langkah 3</p>
                    <h3 class="mt-1 text-lg font-semibold">Unduh PDF atau salin teks</h3>
                    <p class="mt-2 text-sm text-base-content/80">
                        Unduh PDF A4 yang siap cetak atau salin teksnya. Isian Anda tidak disimpan di server,
                        dan Anda tidak perlu membuat akun.
                    </p>
                </li>
            </ol>
        </div>
    </section>
</x-layouts.app>
