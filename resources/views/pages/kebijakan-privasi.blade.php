<x-layouts.app
    :title="'Kebijakan Privasi | ' . config('site.name')"
    :description="'Kebijakan privasi ' . config('site.name') . ': isian surat tidak disimpan di server, data teknis yang kami proses, cookie, layanan pihak ketiga, dan hak Anda.'"
>
    <div class="prose mx-auto max-w-3xl px-4 py-10">
        <h1>Kebijakan Privasi</h1>
        <p><em>Terakhir diperbarui: {{ config('site.legal_updated') }}</em></p>

        <p>
            Kebijakan ini menjelaskan data apa yang diproses {{ config('site.name') }}, untuk apa, dan pilihan yang Anda miliki.
            Kami berusaha menjaga data sesedikit mungkin.
        </p>

        <h2>Ringkasan</h2>
        <ul>
            <li>Isian surat Anda <strong>tidak disimpan</strong> di basis data, berkas, maupun log kami.</li>
            <li>Anda tidak perlu membuat akun.</li>
            <li>Cookie iklan dan analitik pihak ketiga hanya dipakai bila Anda menyetujuinya.</li>
        </ul>

        <h2>1. Isian surat Anda</h2>
        <p>
            Saat Anda mengetik di formulir, isian dikirim ke server kami agar pratinjau dapat dibuat, dan dikirim kembali saat
            Anda mengunduh PDF. Isian itu hanya diproses di memori selama permintaan berlangsung. Setelah respons selesai,
            isian tidak tersimpan di sisi kami. Jika Anda menutup halaman, isian yang belum Anda unduh hilang.
        </p>

        <h2>2. Data teknis</h2>
        <p>
            Seperti situs pada umumnya, server kami dan layanan jaringan di depannya dapat mencatat data teknis kunjungan, yaitu
            alamat IP, jenis peramban dan perangkat, halaman yang diakses, serta waktu akses. Data ini dipakai untuk keamanan,
            mencegah penyalahgunaan (misalnya pembatasan jumlah unduhan), dan memperbaiki masalah teknis. Catatan ini disimpan
            sekitar {{ config('site.log_retention_days') }} hari, lalu dihapus.
        </p>

        <h2>3. Cookie dan penyimpanan di peramban</h2>
        <ul>
            <li><strong>Cookie esensial.</strong> Dipakai agar situs berfungsi dan aman, misalnya cookie sesi dan token keamanan formulir (CSRF). Cookie ini tidak memerlukan persetujuan dan tidak dipakai untuk iklan.</li>
            <li><strong>Pilihan persetujuan.</strong> Pilihan Anda pada banner cookie disimpan di penyimpanan lokal peramban Anda hingga sekitar enam bulan. Anda dapat mengubahnya kapan saja lewat tautan "Pengaturan cookie" di bagian bawah halaman.</li>
            <li><strong>Cookie opsional.</strong> Iklan dan analitik dari pihak ketiga hanya dimuat setelah Anda menekan "Terima". Jika Anda menolak, skrip tersebut tidak dimuat.</li>
        </ul>

        <h2>4. Layanan pihak ketiga</h2>
        <ul>
            <li><strong>Penyedia hosting dan jaringan.</strong> Kami memakai penyedia server dan layanan jaringan atau keamanan, misalnya Cloudflare, yang meneruskan lalu lintas ke server kami dan dapat memproses alamat IP Anda.</li>
            <li><strong>Google AdSense (iklan).</strong> Bila iklan aktif dan Anda menyetujuinya, Google dapat memasang cookie dan memproses data untuk menayangkan iklan. Iklan tidak ditayangkan kepada pengunjung dari wilayah yang mengharuskan mekanisme persetujuan khusus. Pelajari cara Google memakai data di <a href="https://policies.google.com/technologies/partner-sites" rel="noopener" target="_blank">kebijakan Google untuk situs mitra</a>.</li>
            <li><strong>Google Analytics (analitik).</strong> Bila aktif dan Anda menyetujuinya, kami mengukur jumlah kunjungan dan halaman populer untuk memperbaiki situs. Data dipakai secara agregat.</li>
        </ul>
        <p>Kami tidak menjual data pribadi Anda.</p>

        <h2>5. Dasar dan tujuan pemrosesan</h2>
        <p>
            Kami memproses data teknis untuk menjalankan dan mengamankan layanan, dan memproses data cookie opsional berdasarkan
            persetujuan Anda. Isian surat diproses semata-mata untuk menghasilkan pratinjau dan PDF yang Anda minta.
        </p>

        <h2>6. Hak Anda</h2>
        <p>
            Sesuai peraturan yang berlaku di Indonesia, termasuk Undang-Undang Pelindungan Data Pribadi, Anda dapat meminta
            informasi mengenai data pribadi Anda yang kami proses, memperbaikinya, atau memintanya dihapus. Karena kami tidak
            menyimpan isian surat, permintaan biasanya berkaitan dengan data teknis kunjungan. Hubungi kami lewat alamat di bagian
            Kontak di bawah ini.
        </p>

        <h2>7. Anak-anak</h2>
        <p>
            Situs ini ditujukan untuk umum dan tidak secara khusus mengumpulkan data pribadi anak. Bila Anda membuat surat atas
            nama anak, misalnya surat izin sekolah, isian itu tunduk pada ketentuan yang sama: tidak disimpan di server kami.
        </p>

        <h2>8. Keamanan</h2>
        <p>
            Kami memakai koneksi terenkripsi (HTTPS), pembatasan jumlah unduhan, dan praktik pengembangan yang aman untuk
            melindungi layanan. Tidak ada sistem yang sepenuhnya bebas risiko, tetapi dengan tidak menyimpan isian surat, kami
            mengurangi risiko kebocoran data surat Anda.
        </p>

        <h2>9. Perubahan kebijakan</h2>
        <p>
            Kami dapat memperbarui kebijakan ini. Tanggal pembaruan terakhir tercantum di bagian atas halaman. Perubahan yang
            penting akan kami sampaikan di situs.
        </p>

        <h2>10. Kontak</h2>
        <p>
            Pertanyaan tentang kebijakan ini dapat dikirim ke
            <a href="mailto:{{ config('site.contact_email') }}">{{ config('site.contact_email') }}</a>.
        </p>
    </div>
</x-layouts.app>
