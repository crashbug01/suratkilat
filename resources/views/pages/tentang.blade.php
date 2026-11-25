<x-layouts.app
    :title="'Tentang ' . config('site.name') . ': Pembuat Surat Otomatis Gratis'"
    :description="'Kenali ' . config('site.name') . ', situs gratis untuk membuat surat resmi dan semi-resmi berbahasa Indonesia dengan format baku, pratinjau langsung, dan unduhan PDF.'"
>
    <div class="prose mx-auto max-w-3xl px-4 py-10">
        <h1>Tentang {{ config('site.name') }}</h1>

        <p>
            {{ config('site.name') }} adalah situs gratis untuk membuat surat resmi dan semi-resmi berbahasa Indonesia.
            Anda mengisi formulir singkat, surat langsung tersusun di pratinjau dengan format yang lazim dipakai di Indonesia,
            lalu Anda mengunduhnya sebagai PDF A4 yang siap cetak atau menyalin teksnya.
        </p>

        <h2>Mengapa situs ini dibuat</h2>
        <p>
            Mencari contoh surat izin, lamaran kerja, atau surat kuasa biasanya berakhir dengan menyalin teks dan mengedit
            nama, tanggal, serta alamat satu per satu. Hasilnya sering tidak rapi, dan penulisannya belum tentu mengikuti
            kaidah surat Indonesia. {{ config('site.name') }} dibuat agar proses itu cepat, rapi, dan nyaman dipakai di ponsel.
        </p>

        <h2>Apa yang tersedia</h2>
        <ul>
            <li>Berbagai jenis surat yang sering dibutuhkan: surat izin, surat pekerjaan dan magang, serta surat administrasi.</li>
            <li>Formulir yang disesuaikan untuk setiap jenis surat, dengan pemeriksaan isian.</li>
            <li>Pratinjau langsung, unduhan PDF A4, dan tombol salin teks.</li>
            <li>Panduan menulis, contoh surat, dan jawaban atas pertanyaan yang sering diajukan di setiap halaman surat.</li>
        </ul>

        <h2>Prinsip kami</h2>
        <ul>
            <li><strong>Privasi.</strong> Isian surat Anda diproses untuk pratinjau dan PDF, tetapi tidak disimpan di server kami. Lihat <a href="{{ route('page.privacy') }}">Kebijakan Privasi</a>.</li>
            <li><strong>Tanpa akun.</strong> Anda tidak perlu mendaftar untuk membuat surat.</li>
            <li><strong>Iklan yang tidak mengganggu.</strong> Bila ada iklan, letaknya di sela konten dan tidak pernah di dalam formulir, pratinjau, atau berkas PDF yang Anda unduh.</li>
        </ul>

        <h2>Batasan yang perlu Anda ketahui</h2>
        <p>
            Surat yang dihasilkan adalah contoh dan alat bantu penyusunan format. {{ config('site.name') }} bukan layanan hukum
            dan tidak menjamin bahwa suatu surat sah atau diterima oleh instansi tertentu. Setiap instansi dapat memiliki format
            dan persyaratan sendiri, jadi periksa ketentuan pihak yang meminta surat. Untuk urusan penting atau berisiko,
            konsultasikan dengan ahli yang berwenang.
        </p>

        @if (filled(config('site.owner')))
            <h2>Pengelola</h2>
            <p>{{ config('site.name') }} dikelola oleh {{ config('site.owner') }}.</p>
        @endif

        <h2>Saran dan koreksi</h2>
        <p>
            Menemukan salah ketik, format yang kurang sesuai, atau jenis surat yang Anda butuhkan tetapi belum ada?
            Kabari kami lewat halaman <a href="{{ route('page.kontak') }}">Kontak</a>.
        </p>
    </div>
</x-layouts.app>
