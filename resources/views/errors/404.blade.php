<x-layouts.app :title="'Halaman tidak ditemukan | ' . config('site.name')" robots="noindex, nofollow">
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-primary">Halaman tidak ditemukan</h1>
        <p class="mt-4 text-base-content/80">
            Alamat yang Anda tuju tidak ada atau suratnya belum tersedia. Silakan kembali ke beranda dan telusuri
            katalog surat.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn btn-primary min-h-11">Ke beranda</a>
            <a href="{{ route('home') }}#katalog" class="btn btn-ghost min-h-11">Lihat katalog surat</a>
        </div>
    </div>
</x-layouts.app>
