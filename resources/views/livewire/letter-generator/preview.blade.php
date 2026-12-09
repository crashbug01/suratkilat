<h2 id="judul-pratinjau" class="mb-3 text-lg font-semibold">Pratinjau surat</h2>

@if ($this->previewLetter)
    {{-- Kelas .paper (resources/css/app.css) memberi tampilan kertas A4. --}}
    <x-letter-document :letter="$this->previewLetter"
                       class="paper p-6 text-[13px] leading-relaxed sm:p-10" />
@else
    <div class="alert alert-error" role="alert">
        <span>Pratinjau tidak dapat ditampilkan untuk surat ini. Silakan coba lagi nanti.</span>
    </div>
@endif
