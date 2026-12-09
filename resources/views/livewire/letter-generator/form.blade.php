<h2 id="judul-formulir" class="text-lg font-semibold">Isi data surat</h2>
<p class="mb-4 mt-1 text-sm text-base-content/70">
    Kolom bertanda <span class="text-error" aria-hidden="true">*</span><span class="sr-only">bintang</span> wajib diisi.
    Isian Anda tidak disimpan di server.
</p>

{{--
    Perubahan isian dikirim ke Livewire lewat wire:model (pratinjau). Form ini juga menjadi sumber
    unduhan PDF: tombol "Unduh PDF" (di panel pratinjau) mengirimkannya lewat POST ke /{surat}/pdf.
    Enter di kolom teks tidak mengirim form agar tidak memicu unduhan tanpa sengaja.
--}}
<form id="letter-form" method="POST" action="{{ route('letter.pdf', $this->letterType) }}" novalidate
      @keydown.enter="if ($event.target.tagName !== 'TEXTAREA') $event.preventDefault()">
    @csrf
    @foreach ($this->fields as $field)
        <div wire:key="field-{{ $field->key }}">
            <x-letter-field :field="$field" />
        </div>
    @endforeach
</form>

<div class="mt-6 lg:hidden">
    <button type="button" class="btn btn-primary min-h-11 w-full"
            @click="tab = 'preview'; $nextTick(() => $root.scrollIntoView({ behavior: 'smooth' }))">
        Lihat pratinjau surat
    </button>
</div>
