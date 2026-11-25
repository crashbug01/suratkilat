{{--
    Tombol Salin dan Unduh PDF. Teks surat final dibawa di atribut data-text (kosong bila isian belum
    lengkap) sehingga penyalinan terjadi langsung saat diklik, tanpa menunggu server.
    Bila belum lengkap, klik menampilkan galat dan kembali ke tab Formulir.
--}}
<div class="mt-4 flex flex-wrap items-center gap-3">
    <button type="button" class="btn btn-primary min-h-11"
            data-text="{{ $this->copyText }}"
            @click="
                if (! $el.dataset.text) {
                    $wire.showMissing();
                    tab = 'form';
                } else if (navigator.clipboard) {
                    navigator.clipboard.writeText($el.dataset.text).then(() => {
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                    });
                }
            ">
        <span x-text="copied ? 'Tersalin' : 'Salin teks surat'">Salin teks surat</span>
    </button>

    {{--
        Unduh PDF: bila isian lengkap, tombol mengirim form #letter-form (POST /{surat}/pdf).
        Bila belum, klik menampilkan galat dan kembali ke tab Formulir (sama seperti tombol Salin).
        Server tetap memvalidasi ulang, jadi status tombol ini hanya kemudahan, bukan pengaman.
    --}}
    @if ($this->isComplete)
        <button type="submit" form="letter-form" class="btn btn-secondary min-h-11">Unduh PDF</button>
    @else
        <button type="button" class="btn btn-secondary min-h-11"
                @click="$wire.showMissing(); tab = 'form'">Unduh PDF</button>
    @endif

    <p class="text-sm text-base-content/70" aria-live="polite">
        @if ($this->isComplete)
            Surat siap disalin atau diunduh.
        @else
            Lengkapi kolom wajib (bertanda *) untuk menyalin atau mengunduh surat.
        @endif
    </p>
</div>
