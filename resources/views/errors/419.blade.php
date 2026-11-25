<x-layouts.app title="Halaman kedaluwarsa | SuratKilat" robots="noindex, nofollow">
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-primary">Halaman sudah kedaluwarsa</h1>
        <p class="mt-4 text-base-content/80">
            Sesi Anda berakhir karena halaman terlalu lama terbuka. Silakan muat ulang halaman surat,
            isi kembali formulirnya, lalu unduh sekali lagi.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <button type="button" class="btn btn-primary min-h-11" onclick="location.reload()">Muat ulang halaman</button>
            <a href="{{ route('home') }}" class="btn btn-ghost min-h-11">Ke beranda</a>
        </div>
    </div>
</x-layouts.app>
