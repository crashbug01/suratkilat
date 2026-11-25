<x-layouts.app
    :title="'Kontak ' . config('site.name')"
    :description="'Hubungi ' . config('site.name') . ' untuk saran, koreksi format surat, usulan jenis surat baru, atau pertanyaan tentang privasi.'"
>
    <div class="prose mx-auto max-w-3xl px-4 py-10">
        <h1>Kontak</h1>

        <p>
            Kami senang mendengar saran, koreksi, dan usulan dari Anda. Cara termudah menghubungi kami adalah lewat email:
        </p>

        <p class="not-prose">
            <a href="mailto:{{ config('site.contact_email') }}" class="btn btn-primary min-h-11">{{ config('site.contact_email') }}</a>
        </p>

        <h2>Yang bisa Anda sampaikan</h2>
        <ul>
            <li>Kesalahan ejaan, tata bahasa, atau format pada surat atau panduan.</li>
            <li>Usulan jenis surat baru yang Anda butuhkan.</li>
            <li>Masalah teknis, misalnya PDF yang tidak terunduh atau tampilan yang rusak di ponsel.</li>
            <li>Pertanyaan tentang privasi atau permintaan terkait data pribadi Anda.</li>
        </ul>

        <h2>Yang sebaiknya tidak dikirim</h2>
        <p>
            Jangan mengirim isian surat lengkap, NIK, atau data pribadi sensitif lewat email. Untuk melaporkan masalah,
            cukup sebutkan nama jenis surat, perangkat, dan peramban yang Anda pakai, serta langkah yang menimbulkan masalah.
        </p>

        <h2>Waktu balasan</h2>
        <p>
            Kami berusaha membalas dalam beberapa hari kerja. Kami tidak dapat memberikan nasihat hukum atau memeriksa
            keabsahan surat tertentu.
        </p>
    </div>
</x-layouts.app>
