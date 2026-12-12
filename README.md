<p align="center"><img src="docs/assets/banner.svg" width="100%" alt="SuratKilat: pembuat surat resmi berbahasa Indonesia"></p>

<p align="center">
<p align="center">
<a href="README.md"><img src="https://img.shields.io/badge/Bahasa_Indonesia-aktif-2563eb?style=for-the-badge" alt="Bahasa Indonesia"></a>
<a href="README.en.md"><img src="https://img.shields.io/badge/English-switch-lightgrey?style=for-the-badge" alt="English"></a>
<a href="https://github.com/crashbug01/suratkilat/commits/main"><img src="https://img.shields.io/github/last-commit/crashbug01/suratkilat" alt="Last Commit"></a>
<a href="https://github.com/crashbug01/suratkilat/stargazers"><img src="https://img.shields.io/github/stars/crashbug01/suratkilat?style=flat" alt="Stars"></a>
<img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
<img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
<a href="https://opensource.org/licenses/MIT"><img src="https://img.shields.io/badge/license-MIT-green" alt="License MIT"></a>
</p>

<p align="center">
Pembuat surat resmi dan semi-resmi berbahasa Indonesia. Isi formulir singkat, lihat hasilnya langsung, lalu unduh sebagai PDF A4.
</p>

---

## Tentang proyek

Mencari contoh surat izin, lamaran kerja, atau surat kuasa biasanya berakhir dengan menyalin teks lalu mengganti nama, tanggal, dan alamat satu per satu. Hasilnya sering kurang rapi dan belum tentu mengikuti kaidah surat Indonesia.

SuratKilat dibuat untuk memangkas proses itu. Pengunjung memilih jenis surat, mengisi formulir yang sudah disesuaikan, dan surat tersusun otomatis dengan format baku di sisi kanan layar. Tidak perlu membuat akun, dan isian tidak disimpan di server.

Proyek ini juga dirancang sebagai contoh aplikasi Laravel yang utuh: dari pemodelan data, mesin template buatan sendiri, ekspor PDF, SEO, sampai keamanan, performa, dan pengujian otomatis. Bagian-bagian itu dijelaskan di bawah supaya mudah ditelusuri.

## Fitur utama

**Untuk pengunjung**

- **Sepuluh jenis surat** dalam tiga kategori: Surat Izin, Surat Pekerjaan dan Magang, serta Surat Administrasi.
- **Formulir dinamis** yang berbeda untuk tiap jenis surat, lengkap dengan validasi dan pesan galat berbahasa Indonesia. Galat baru muncul setelah sebuah kolom disentuh, jadi formulir tidak langsung penuh pesan merah saat dibuka.
- **Pratinjau langsung.** Setiap perubahan isian langsung tercermin di surat. Kolom wajib yang masih kosong tampil sebagai placeholder, misalnya `[Nama Lengkap]`.
- **Unduh PDF A4** siap cetak, atau **salin teks** surat dengan satu klik.
- **Panduan menulis, contoh surat, dan FAQ** di setiap halaman surat.
- **Nyaman di ponsel**, diuji sampai lebar layar 360 px.
- **Tanpa akun dan tanpa penyimpanan isian.** Isian hanya hidup di halaman dan permintaan yang sedang berjalan.

**Untuk pengembang dan pengelola**

- **Menambah surat cukup dengan menambah data.** Satu surat adalah satu kelas definisi (skema field, template isi, FAQ, dan contoh data); tidak ada kode komponen atau rute yang perlu diubah.
- **Seluruh pengaturan situs lewat `.env`**: nama situs, kontak, ID iklan, ID analitik, masa simpan log, dan banner cookie.
- **Iklan dan analitik mati secara bawaan** sampai ID-nya diisi, sehingga aman untuk lokal dan staging.

### Daftar surat yang tersedia

| Kategori                   | Jenis surat                                                                 |
| -------------------------- | --------------------------------------------------------------------------- |
| Surat Izin                 | Izin Sakit, Izin Tidak Masuk Sekolah, Izin Tidak Masuk Kerja                |
| Surat Pekerjaan dan Magang | Lamaran Kerja, Pengunduran Diri, Permohonan Cuti, Pengajuan Magang atau PKL |
| Surat Administrasi         | Surat Kuasa, Surat Pernyataan, Surat Keterangan Domisili                    |

Contoh hasil PDF untuk setiap surat ada di [`docs/contoh-hasil`](docs/contoh-hasil), jadi hasil akhirnya bisa dilihat tanpa menjalankan aplikasi.

## Cara menggunakan

1. Buka beranda dan pilih kategori, atau langsung pilih jenis surat.
2. Isi formulir. Pratinjau di samping akan ikut berubah.
3. Setelah semua kolom wajib terisi, pilih **Unduh PDF** atau **Salin teks**.
4. Bila ada kolom yang belum lengkap, menekan tombol tersebut akan menampilkan semua galat sekaligus.

Surat yang dihasilkan adalah contoh dan alat bantu penyusunan format. Setiap instansi bisa punya ketentuan sendiri, jadi periksa persyaratan pihak yang meminta surat.

## Stack dan teknologi

| Lapisan              | Pilihan                                                                                      |
| -------------------- | -------------------------------------------------------------------------------------------- |
| Bahasa dan framework | PHP 8.3 atau lebih baru, Laravel 13                                                          |
| Antarmuka dinamis    | Livewire 4 dan Alpine.js                                                                     |
| Tampilan             | Blade, Tailwind CSS v4, daisyUI v5 (tema kustom), font Instrument Sans                       |
| Build frontend       | Vite 8                                                                                       |
| Ekspor PDF           | `barryvdh/laravel-dompdf`                                                                    |
| Basis data           | SQLite (lokal dan CI), skema portabel ke basis data lain                                     |
| Pengujian            | Pest 4, Playwright, axe-core, Lighthouse CI, `node --test`                                   |
| Kualitas kode        | Laravel Pint, Larastan (PHPStan level 5), `declare(strict_types=1)` di seluruh kode aplikasi |
| CI                   | GitHub Actions                                                                               |

## Keputusan teknis yang layak dilihat

Semua keputusan arsitektur dicatat sebagai ADR di [`docs/adr`](docs/adr), lengkap dengan konteks, alasan, dan konsekuensinya. Ringkasannya:

**Mesin template buatan sendiri.** Isi surat ditulis dengan sintaks kecil (`{{ kunci }}`, `{{#if}}`, `{{else}}`, `{{/if}}`) yang diurai menjadi pohon data oleh `TemplateParser`, lalu ditafsirkan oleh `LetterRenderer`. Tidak ada `eval`, pemanggilan fungsi, atau ekspresi bebas. Nilai dari pengguna disisipkan setelah template diurai, sehingga teks seperti `{{ ... }}` yang diketik pengguna tidak pernah ditafsirkan. Pratinjau, PDF, dan teks salinan memakai satu hasil render yang sama.

**Formulir dibangun dari skema.** Aturan validasi, label, dan nilai awal berasal dari `FieldSchemaBuilder`, bukan ditulis per surat. Satu komponen Livewire (`LetterGenerator`) melayani seluruh jenis surat. Seluruh field divalidasi ulang di setiap perubahan, sehingga galat lintas-field seperti tanggal selesai yang lebih awal dari tanggal mulai selalu mutakhir.

**PDF yang aman dan konsisten.** Unduhan memakai form POST biasa, bukan aksi Livewire, supaya validasi ulang di server dan pembatasan laju ada di level rute. PDF dibuat di memori tanpa menulis isian ke disk, dengan sumber daya eksternal dan PHP di dalam template dimatikan. Font otomatis beralih ke DejaVu Serif bila isi surat memuat karakter di luar Windows-1252. Paragraf terakhir dan blok tanda tangan ditahan sepaket agar tanda tangan tidak pernah sendirian di halaman baru.

**SEO dan data terstruktur.** JSON-LD (BreadcrumbList, WebSite, WebApplication, FAQPage) dibuat oleh kelas murni yang diuji. Sitemap dan `robots.txt` dihasilkan dinamis, dan `robots.txt` menutup seluruh situs di luar produksi agar staging tidak terindeks. Konten panduan disimpan sebagai berkas PHP di `database/content/letters`, dijaga oleh tes kualitas (struktur, panjang minimum, keunikan, dan validitas tautan internal).

**Persetujuan cookie dan iklan yang bertanggung jawab.** Banner cookie ditulis dengan JavaScript tanpa framework, dan logikanya diuji terpisah. Iklan serta analitik tidak dimuat sebelum pengunjung menyetujui. Iklan juga tidak ditayangkan untuk pengunjung dari EEA, Inggris, dan Swiss karena banner sederhana bukan CMP bersertifikat. Keputusannya diambil lewat endpoint `GET /ads/eligibility` yang membaca `CF-IPCountry`, sehingga halaman surat tetap bisa di-cache.

**Cache dua tingkat.** Halaman publik tanpa token (beranda, kategori, halaman statis) di-cache penuh, dengan pemeriksaan isi sebagai pengaman agar halaman yang memuat token CSRF atau komponen Livewire tidak pernah ikut tersimpan. Halaman surat tidak di-cache penuh; yang di-cache adalah potongannya. Semua kunci cache memakai versi global, jadi pembersihan cukup dengan `php artisan pages:flush`.

**Keamanan berlapis.**

- Content-Security-Policy yang dimulai dari mode `report-only` (laporan masuk ke `POST /csp-report`), dengan opsi `enforce` setelah masa pengamatan bersih.
- HSTS (hanya produksi dan HTTPS), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, dan `Permissions-Policy`.
- Pembatasan laju: unduhan PDF 10 per menit dan 60 per jam per IP, pembaruan Livewire 300 per menit, dan laporan CSP 30 per menit.
- Output di-escape di lapisan tampilan, dan hanya kunci yang ada di skema yang diteruskan ke renderer.

**Aksesibilitas yang ditegakkan otomatis** di tiga lapis: audit HTML statis di tes fitur, tes kontras warna tema langsung dari `app.css`, dan axe-core di browser.

## Pengujian dan kualitas

- Lebih dari 250 kasus uji Pest (unit dan fitur) yang mencakup mesin template, validasi skema, render PDF, SEO, sitemap, keamanan header, cache, anggaran query, dan kelengkapan konten.
- Uji JavaScript dengan `node --test` untuk persetujuan cookie, aksi tombol, dan kontras tema.
- Sekitar 30 skenario end-to-end Playwright pada tiga profil perangkat (ponsel 360 px, ponsel umum, dan desktop) untuk alur utama, responsivitas, aksesibilitas, serta cookie dan keamanan.
- Lighthouse CI dengan target performa, aksesibilitas, dan SEO di atas 90, CLS di bawah 0,1, dan LCP di bawah 2,5 detik.
- GitHub Actions menjalankan audit dependensi (`composer audit`, `npm audit`), Pint, Larastan, uji JavaScript, dan Pest pada setiap push dan pull request.

## Struktur proyek

```
app/
  Http/Controllers/        Beranda, kategori, halaman surat, PDF, sitemap, robots, CSP, kelayakan iklan
  Http/Middleware/         SecurityHeaders, CachePublicPage
  Livewire/                LetterGenerator (formulir dinamis dan pratinjau)
  Services/Letter/         TemplateParser, LetterRenderer, FieldSchemaBuilder, DateFormatter, PdfExporter
  Services/Seo/            JsonLd, SitemapBuilder, RobotsTxt
  Services/Security/       CspPolicy
  Services/Performance/    PageCache
  Services/Ads/            AdPolicy
database/
  migrations/              Kategori, jenis surat, FAQ, artikel
  seeders/Letters/         Satu kelas definisi per jenis surat
  content/letters/         Panduan dan FAQ per surat
resources/                 Blade, Tailwind, JavaScript (consent, actions)
tests/                     Feature, Unit, e2e (Playwright), js (node --test)
docs/                      ADR, panduan harian, contoh hasil PDF, contoh konfigurasi Nginx
```

## Menjalankan secara lokal

Prasyarat: PHP 8.3 atau lebih baru, Composer, dan Node.js (disarankan versi LTS).

```bash
git clone https://github.com/crashbug01/suratkilat.git
cd suratkilat

composer setup                 # install dependensi, salin .env, buat key, migrasi, build aset
php artisan db:seed            # isi kategori dan sepuluh jenis surat

composer dev                   # atau: php artisan serve  dan  npm run dev
```

Aplikasi berjalan di `http://localhost:8000`.

### Perintah yang sering dipakai

```bash
composer test                  # seluruh tes Pest
composer lint                  # cek gaya kode (Pint)
composer analyse               # analisis statis (Larastan)
composer check                 # lint, analyse, dan tes sekaligus

npm run test:js                # uji JavaScript
npm run e2e:install            # pasang browser untuk Playwright (sekali saja)
npm run e2e                    # uji end-to-end (butuh basis data yang sudah di-seed)
npm run lighthouse             # audit Lighthouse

php artisan pages:flush        # kosongkan cache halaman publik
```

## Konfigurasi

Salinan contoh ada di `.env.example` (lokal) dan `.env.production.example` (produksi). Pengaturan yang paling relevan:

| Variabel                                        | Fungsi                                                                        |
| ----------------------------------------------- | ----------------------------------------------------------------------------- |
| `SITE_NAME`, `SITE_OWNER`, `SITE_CONTACT_EMAIL` | Identitas situs yang tampil di halaman Tentang, Kontak, dan Kebijakan Privasi |
| `SITE_COOKIE_BANNER`                            | Mengaktifkan banner persetujuan cookie                                        |
| `SITE_LOG_RETENTION_DAYS`                       | Lama log disimpan, dikutip di Kebijakan Privasi                               |
| `ADSENSE_CLIENT`, `ADSENSE_SLOT_CONTENT`        | ID iklan; kosong berarti tidak ada iklan sama sekali                          |
| `GA4_ID`                                        | ID analitik; hanya dimuat setelah pengunjung menyetujui                       |
| `PAGE_CACHE`, `PAGE_CACHE_TTL`                  | Cache halaman penuh (mati secara bawaan, aktifkan di produksi)                |
| `CSP_MODE`                                      | `off`, `report-only`, atau `enforce`                                          |
| `HSTS_ENABLED`, `HSTS_MAX_AGE`                  | Pengaturan HSTS                                                               |

Contoh konfigurasi Nginx tersedia di [`docs/server/nginx.conf.contoh`](docs/server/nginx.conf.contoh). Di belakang Cloudflare atau proxy lain, atur trusted proxies agar pembatasan laju membaca IP pengunjung yang benar.

## Menambah jenis surat baru

1. Salin salah satu kelas di `database/seeders/Letters/` dan ubah `definition()` serta `sample()`: kategori, judul, skema field, template isi, FAQ, dan data contoh.
2. Daftarkan kelas itu di `LetterTypeSeeder`.
3. Tambahkan berkas panduan di `database/content/letters/{slug}.php`.
4. Jalankan `php artisan db:seed --class=LetterTypeSeeder`.

Seeder akan menolak template yang memakai kunci yang tidak ada di skema, sehingga salah ketik terdeteksi sebelum sampai ke pengunjung.

## Keahlian yang tercermin dalam proyek ini

- Pengembangan aplikasi Laravel modern: routing, Eloquent, migrasi, seeder, factory, middleware, rate limiter, dan service class yang terpisah dengan jelas.
- Livewire untuk antarmuka reaktif tanpa meninggalkan Blade, dengan pertimbangan SEO dan cache.
- Perancangan parser dan renderer template yang aman dari injeksi.
- Pembuatan dokumen PDF di sisi server, termasuk penanganan font dan tata letak halaman.
- SEO teknis: data terstruktur, sitemap, robots, dan konten yang diuji kualitasnya.
- Keamanan web: CSP, HSTS, header keamanan, pembatasan laju, validasi di sisi server, dan perlindungan privasi.
- Performa: strategi cache bertingkat, anggaran query yang diuji, dan target Lighthouse.
- Aksesibilitas dan desain responsif yang diverifikasi secara otomatis.
- Praktik rekayasa perangkat lunak: pengujian berlapis, analisis statis, CI, audit dependensi, dan dokumentasi keputusan lewat ADR.

## Dokumentasi tambahan

- [`docs/adr`](docs/adr): catatan keputusan arsitektur (stack, sintaks template, formulir dinamis, ekspor PDF, SEO dan cookie, serta kualitas dan keamanan).
- `docs/HARI-1_Panduan.md` sampai `docs/HARI-6_Panduan.md`: panduan pengerjaan Sprint 1 hari demi hari.
- [`docs/contoh-hasil`](docs/contoh-hasil): contoh PDF untuk setiap jenis surat.

## Pengembang

Dikembangkan oleh Muhammad Prima Saifullah.

## Lisensi

Proyek ini dibangun di atas [Laravel](https://laravel.com), yang dirilis di bawah [lisensi MIT](https://opensource.org/licenses/MIT).
