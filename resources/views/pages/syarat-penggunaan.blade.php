<x-layouts.app
    :title="'Syarat Penggunaan | ' . config('site.name')"
    :description="'Syarat penggunaan ' . config('site.name') . ': sifat layanan sebagai alat bantu, tanggung jawab pengguna, penggunaan wajar, hak cipta, dan batas tanggung jawab.'"
>
    <div class="prose mx-auto max-w-3xl px-4 py-10">
        <h1>Syarat Penggunaan</h1>
        <p><em>Terakhir diperbarui: {{ config('site.legal_updated') }}</em></p>

        <p>
            Dengan memakai {{ config('site.name') }}, Anda menyetujui syarat berikut. Jika tidak setuju, mohon tidak
            menggunakan situs ini.
        </p>

        <h2>1. Sifat layanan</h2>
        <p>
            {{ config('site.name') }} adalah alat bantu untuk menyusun surat berdasarkan isian Anda. Surat, contoh, dan panduan
            di situs ini bersifat informatif. Semuanya <strong>bukan nasihat hukum</strong> dan bukan pengganti konsultasi
            dengan ahli yang berwenang, seperti notaris atau penasihat hukum.
        </p>

        <h2>2. Tanggung jawab Anda atas surat</h2>
        <ul>
            <li>Anda bertanggung jawab penuh atas kebenaran dan kelengkapan isi surat yang Anda buat.</li>
            <li>Anda bertanggung jawab memastikan surat sesuai dengan persyaratan pihak yang meminta, termasuk format, tanda tangan, materai, dan pengesahan.</li>
            <li>Anda tidak boleh memakai layanan ini untuk membuat surat yang palsu, menyesatkan, melanggar hukum, atau merugikan pihak lain, termasuk memalsukan identitas atau dokumen.</li>
        </ul>

        <h2>3. Penggunaan yang wajar</h2>
        <p>
            Untuk menjaga layanan tetap tersedia bagi semua orang, jumlah unduhan dibatasi per alamat IP. Anda tidak boleh
            membebani atau mengganggu layanan, memakai skrip atau otomatisasi untuk mengambil konten secara massal, atau
            mencoba menembus pembatasan dan pengamanan situs.
        </p>

        <h2>4. Hak kekayaan intelektual</h2>
        <p>
            Surat yang Anda hasilkan dari isian Anda sendiri bebas Anda gunakan untuk keperluan pribadi maupun usaha.
            Tampilan, kode, struktur template, panduan, dan teks contoh di situs ini adalah milik pengelola dan tidak boleh
            disalin atau diterbitkan ulang secara massal tanpa izin tertulis.
        </p>

        <h2>5. Tanpa jaminan</h2>
        <p>
            Layanan disediakan "sebagaimana adanya". Kami berupaya menjaga format dan bahasa sebaik mungkin, tetapi tidak
            menjamin bahwa surat bebas kesalahan, sah menurut hukum, atau akan diterima oleh instansi tertentu, dan tidak
            menjamin layanan selalu tersedia tanpa gangguan.
        </p>

        <h2>6. Batas tanggung jawab</h2>
        <p>
            Sejauh diizinkan hukum, pengelola tidak bertanggung jawab atas kerugian yang timbul dari penggunaan atau
            ketidakmampuan menggunakan layanan, termasuk surat yang ditolak atau kesalahan yang tidak Anda periksa sebelum
            mengunduh.
        </p>

        <h2>7. Tautan dan layanan pihak ketiga</h2>
        <p>
            Situs ini dapat memuat tautan atau iklan dari pihak ketiga. Kami tidak mengendalikan dan tidak bertanggung jawab
            atas isi atau praktik mereka. Lihat <a href="{{ route('page.privacy') }}">Kebijakan Privasi</a> untuk penjelasannya.
        </p>

        <h2>8. Perubahan layanan dan syarat</h2>
        <p>
            Kami dapat mengubah, menangguhkan, atau menghentikan sebagian layanan, dan dapat memperbarui syarat ini. Tanggal
            pembaruan terakhir tercantum di bagian atas halaman. Dengan terus memakai situs setelah perubahan, Anda dianggap
            menyetujui syarat yang diperbarui.
        </p>

        <h2>9. Hukum yang berlaku</h2>
        <p>Syarat ini tunduk pada hukum Republik Indonesia.</p>

        <h2>10. Kontak</h2>
        <p>
            Pertanyaan tentang syarat ini dapat dikirim ke
            <a href="mailto:{{ config('site.contact_email') }}">{{ config('site.contact_email') }}</a>.
        </p>
    </div>
</x-layouts.app>
