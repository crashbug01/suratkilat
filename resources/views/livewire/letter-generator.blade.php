{{--
    Akar komponen: satu elemen. State tab (mobile) dan status "tersalin" dikelola Alpine.
    Di layar lg ke atas formulir dan pratinjau tampil berdampingan, tab disembunyikan.
--}}
<div x-data="{ tab: 'form', copied: false }" class="grid gap-6 lg:grid-cols-2 lg:items-start">
    {{--
        Pilihan tampilan di ponsel: dua tombol pengalih (aria-pressed), bukan role="tab". Pola tab ARIA menuntut
        navigasi tombol panah dan tabindex berpindah; tombol pengalih lebih sederhana dan tepat untuk kebutuhan ini.
    --}}
    <div role="group" aria-label="Pilih tampilan" class="tabs tabs-box col-span-full lg:hidden">
        <button type="button" id="tab-form" aria-controls="panel-form"
                class="tab min-h-11 flex-1"
                :class="{ 'tab-active': tab === 'form' }"
                :aria-pressed="tab === 'form' ? 'true' : 'false'"
                @click="tab = 'form'">Formulir</button>
        <button type="button" id="tab-preview" aria-controls="panel-preview"
                class="tab min-h-11 flex-1"
                :class="{ 'tab-active': tab === 'preview' }"
                :aria-pressed="tab === 'preview' ? 'true' : 'false'"
                @click="tab = 'preview'">Pratinjau</button>
    </div>

    <section id="panel-form" aria-labelledby="judul-formulir"
             class="lg:block" :class="tab === 'form' ? 'block' : 'hidden'">
        @include('livewire.letter-generator.form')
    </section>

    <section id="panel-preview" aria-labelledby="judul-pratinjau"
             class="lg:sticky lg:top-4 lg:block lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto"
             :class="tab === 'preview' ? 'block' : 'hidden'">
        {{-- Dibuat bertahap: S3-02 (preview) dan S3-03 (actions). Aman bila berkas belum ada. --}}
        @includeIf('livewire.letter-generator.preview')
        @includeIf('livewire.letter-generator.actions')
    </section>
</div>
