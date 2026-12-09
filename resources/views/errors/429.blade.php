<x-layouts.app title="Terlalu banyak permintaan | SuratKilat" robots="noindex, nofollow">
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-primary">Terlalu banyak permintaan</h1>
        <p class="mt-4 text-base-content/80">
            Anda sudah mengunduh surat beberapa kali dalam waktu singkat. Mohon tunggu sebentar,
            lalu coba lagi. Isian pada formulir sebelumnya tidak disimpan di server, jadi gunakan tombol
            Kembali di browser agar isian Anda masih terlihat.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <button type="button" class="btn btn-primary min-h-11" data-action="history-back">Kembali ke formulir</button>
            <a href="{{ route('home') }}" class="btn btn-ghost min-h-11">Ke beranda</a>
        </div>
    </div>
</x-layouts.app>
