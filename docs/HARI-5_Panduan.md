# Panduan Hari 5: SEO dan Konten (6 jam)

Sprint 1 SuratKilat, MVP Rilis 1. Acuan: Rencana Sprint bagian 4 dan 5, PRD 6.2 (FR-07, FR-08, FR-09), 6.5 (UC-03, UC-09), 11 (strategi SEO dan AdSense), 12 (keamanan dan privasi), 15 (risiko konten tipis).

**Prasyarat:** Hari 1 sampai 4 selesai (10 surat ter-seed, PDF berfungsi, CI hijau).

**Hasil akhir hari ini:** setiap halaman surat memuat panduan, contoh, FAQ, data terstruktur, dan tautan ke surat terkait; sitemap dan robots.txt aktif; empat halaman statis, banner cookie, dan slot iklan siap pakai.

## Dua temuan eksternal yang mengubah rencana (diverifikasi hari ini)

PRD dan Rencana Sprint ditulis sebelum beberapa hal ini diperiksa. Keduanya diverifikasi lewat pencarian dan memengaruhi isi paket:

1. **Rich result FAQ Google sudah dihentikan (7 Mei 2026)**, dan laporan FAQ di Search Console ikut hilang; HowTo sudah dihentikan sejak 2023. `FAQPage` tetap dipasang karena murah dan membantu mesin memahami isi halaman, tetapi **jangan mengharapkan tampilan khusus di hasil pencarian**. `HowTo` tidak dipasang. `BreadcrumbList` masih aktif. Nilai SEO utama ada pada isi FAQ yang terlihat di halaman, bukan pada markup-nya.
2. **Iklan AdSense kepada pengunjung EEA, Inggris, dan Swiss mewajibkan CMP bersertifikat Google** (terintegrasi dengan IAB TCF). Banner cookie sederhana di paket ini **bukan** CMP bersertifikat. Pengamannya: iklan tidak ditayangkan ke wilayah itu (dan ke negara yang tidak diketahui) lewat endpoint kelayakan. Jika kelak ingin menayangkan iklan ke wilayah itu, pasang CMP bersertifikat. Periksa kebijakan Google terbaru sebelum mengajukan AdSense.

## Cara kerja (baca dulu, 10 menit)

```
Halaman surat  /{slug}
 ├─ <head>: title, description, canonical, Open Graph, Twitter Card, JSON-LD (Breadcrumb, WebApplication, FAQPage)
 ├─ H1 + intro
 ├─ Alat: formulir + pratinjau + Salin + Unduh PDF        (hari 3 dan 4)
 ├─ Slot iklan (hanya bila dikonfigurasi, hanya di sini)
 ├─ Contoh surat    ← data fiktif format_options['example'], dirender renderer yang sama
 ├─ Panduan         ← guide_content (Markdown aman) dari database/content/letters/{slug}.php
 ├─ FAQ             ← faqs
 └─ Surat terkait   ← LetterType::relatedLetters()

Seluruh situs:   /sitemap.xml  /robots.txt  /tentang  /kontak  /kebijakan-privasi  /syarat-penggunaan
                 footer (kategori, halaman statis, Pengaturan cookie)   banner cookie   404 noindex

Persetujuan:  consent.js ── belum memilih → banner; "Tolak" → tidak ada skrip pihak ketiga
                       └── "Terima" → GA4 dimuat; iklan dimuat hanya bila GET /ads/eligibility = true
```

## Ringkasan jadwal

Total 6 jam. Urutan berbeda dari Rencana Sprint karena halaman statis harus ada sebelum sitemap bisa memuatnya, dan konten (S5-03) paling mudah ditinjau setelah halamannya tampil lengkap. Seluruh berkas disalin sekali di awal (langkah 0) supaya aplikasi tidak error di tengah jalan; setiap tugas setelahnya berisi pemahaman, konfigurasi, uji manual, tes, dan commit.

| Urutan | Tugas | Jam | Hasil |
|---|---|---|---|
| 0 | Persiapan dan salin berkas | 0,25 (dari cadangan) | Semua berkas terpasang, aplikasi berjalan |
| 1 | S5-01 SEO teknis | 1,0 | Meta, Open Graph, JSON-LD, noindex di halaman galat |
| 2 | S5-04 Halaman statis | 0,75 | Tentang, Kontak, Kebijakan Privasi, Syarat Penggunaan |
| 3 | S5-02 Sitemap dan robots.txt | 0,5 | `/sitemap.xml` dan `/robots.txt` dinamis |
| 4 | S5-06 Tautan internal | 0,5 | Surat terkait, kategori di footer |
| 5 | S5-03 Panduan, contoh, dan FAQ | 2,0 | 10 surat berisi konten orisinal yang ditinjau |
| 6 | S5-05 Banner cookie dan slot iklan | 0,75 | Persetujuan, kelayakan negara, slot dengan ruang tetap |
| 7 | S5-07 Cadangan dan penutup | 0,25 | `composer check`, uji JS, Lighthouse, CI hijau |

Cadangan S5-07 menjadi 0,5 jam sesuai rencana setelah dikurangi 0,25 jam untuk langkah 0.

## Isi paket file

Berkas bertanda (menimpa) menggantikan versi hari sebelumnya.

```
config/site.php                                       pengaturan situs (kontak, ID iklan, dll.)
app/Services/Seo/{SitemapBuilder,RobotsTxt,JsonLd}.php
app/Services/Ads/AdPolicy.php
app/Http/Controllers/{Sitemap,Robots,AdEligibility}Controller.php
app/Http/Controllers/{LetterType,Category,Home}Controller.php   (menimpa)
app/Models/LetterType.php                             (menimpa; relatedLetters)
routes/web.php                                        (menimpa)
database/seeders/LetterTypeSeeder.php                 (menimpa; memuat konten dan contoh)
database/seeders/Letters/Surat{Kuasa,Pernyataan,KeteranganDomisili}.php   (menimpa; NIK contoh jelas fiktif)
database/content/letters/*.php                        panduan dan FAQ 10 surat
resources/views/components/layouts/app.blade.php      (menimpa)
resources/views/components/{json-ld,cookie-banner,ad-slot,related-letters}.blade.php
resources/views/components/site-footer.blade.php      (menimpa)
resources/views/{home,letters/show,categories/show}.blade.php   (menimpa)
resources/views/pages/{tentang,kontak,kebijakan-privasi,syarat-penggunaan}.blade.php
resources/views/errors/{404,429,419}.blade.php        (404 baru; 429 dan 419 menimpa)
resources/css/app.css                                 (menimpa; plugin typography)
resources/js/{app,consent}.js                         (app.js menimpa)
tests/Unit/{SitemapBuilder,RobotsTxt,JsonLd,AdPolicy,LetterContent}Test.php
tests/Feature/{SeoMeta,Sitemap,Robots,StaticPages,CookieAndAds,RelatedLetters,ContentSeed}Test.php
tests/Feature/LetterTypePageTest.php                  (menimpa; tes "bagian kosong")
tests/js/consent.test.mjs
docs/adr/0005-seo-konten-dan-persetujuan-cookie.md
.env.example.tambahan, package.json.tambahan          catatan, bukan berkas yang disalin utuh
```

**Status pengujian paket ini (jujur):**

- **Sudah dijalankan di sandbox:** 233 kasus tes unit PHP lulus (termasuk 132 kasus dari hari 1 sampai 4), dan 10 tes JavaScript lulus dengan `node --test`. Tes unit baru mencakup pembuat sitemap (XML valid, escape, batas 50.000 URL), robots.txt, JSON-LD (termasuk pengamanan `</script>`), kebijakan negara iklan, serta kualitas konten 10 surat (struktur, panjang, keunikan, tautan internal valid, penafian hukum, tidak ada sisa `{{` atau HTML). Logika murni `consent.js` (urai dan serialisasi pilihan, kedaluwarsa, versi, cap waktu masa depan, aturan pemuatan iklan dan analitik) juga diuji.
- **Belum pernah dijalankan:** controller, seluruh tampilan Blade, banner cookie di browser (bagian DOM `consent.js`), dan semua tes Feature (43 tes baru), karena butuh proyek Laravel dan browser. Perlakukan sebagai kode yang sudah ditinjau tetapi belum dieksekusi.
- **Fakta eksternal** (rich result FAQ, persyaratan CMP Google) diverifikasi lewat pencarian pada hari ini. Kebijakan Google dapat berubah; periksa ulang sebelum mengajukan AdSense.

---

## Langkah 0. Persiapan dan salin berkas (15 menit)

```bash
git checkout -b hari-5                         # opsional

# dependensi front-end
npm install -D @tailwindcss/typography
npm uninstall axios
rm resources/js/bootstrap.js                   # tidak dipakai; resources/js/app.js baru hanya mengimpor consent.js

# robots.txt statis bawaan Laravel akan menimpa rute dinamis; hapus
rm public/robots.txt
```

Tambahkan skrip uji JavaScript di `package.json` (bagian `scripts`), lihat `package.json.tambahan`:

```json
"test:js": "node --test \"tests/js/*.test.mjs\""
```

Salin seluruh isi paket ke proyek (menimpa berkas bertanda di atas), lalu tambahkan isi `.env.example.tambahan` ke `.env` **dan** `.env.example` (CI memakai `.env.example`):

```bash
php artisan config:clear && php artisan view:clear
php artisan migrate:fresh --seed
composer run dev
```

Jangan lupa mengisi `SITE_CONTACT_EMAIL` dengan alamat email yang benar-benar Anda baca. Nilai bawaannya adalah alamat contoh.

Bila di langkah ini muncul galat, lihat tabel Masalah Umum di bawah. Setelah beranda dan halaman surat terbuka, lanjutkan.

---

## 1. S5-01 SEO teknis (1 jam)

### 1.1 Yang berubah pada `<head>` (15 menit)

`components/layouts/app.blade.php` kini memuat, di setiap halaman:

| Elemen | Aturan |
|---|---|
| `<title>` dan `meta description` | Unik per halaman. Judul sampai sekitar 60 karakter, deskripsi 100 sampai 160 karakter (tes memeriksanya untuk 10 surat) |
| `canonical` | `url()->current()`: tanpa query string, satu URL baku per halaman |
| Open Graph dan Twitter Card | Judul, deskripsi, url, locale `id_ID`, kartu ringkas. Gambar belum ada; kartu `summary` aman tanpa gambar |
| `meta robots` | Hanya bila diminta; halaman 404, 429, dan 419 memakai `noindex, nofollow` |
| Slot `head` | Tempat JSON-LD tiap halaman |

### 1.2 Data terstruktur (25 menit)

| Halaman | Data |
|---|---|
| Beranda | `WebSite` |
| Kategori | `BreadcrumbList` (Beranda, Kategori) |
| Surat | `BreadcrumbList` (Beranda, Kategori, Surat), `WebApplication` (gratis, Indonesia), `FAQPage` bila ada FAQ |

`JsonLd` hanya merakit larik; `JsonLd::encode()` mengubah menjadi JSON dengan flag `JSON_HEX_TAG|AMP|APOS|QUOT`. Tanpa itu, FAQ yang berisi `</script>` dapat menutup tag script dan menyisipkan HTML (diuji di `SeoMetaTest` dan `JsonLdTest`). Skrip bertipe `application/ld+json` tidak dieksekusi, jadi aman terhadap CSP hari 6.

Ingat temuan di atas: `FAQPage` tidak akan memberi tampilan khusus. Jangan menghabiskan waktu menguji "rich result FAQ".

### 1.3 Periksa manual (15 menit)

1. Buka `/surat-izin-sakit`, "lihat sumber halaman": pastikan satu `<h1>`, satu `<link rel="canonical">`, meta Open Graph, dan tiga blok `application/ld+json`.
2. Salin setiap blok JSON-LD ke validator schema.org (validator.schema.org) dan pastikan tanpa galat. Uji Rich Results Google (search.google.com/test/rich-results) baru bisa dipakai setelah situs tayang (hari 7); catat sebagai tugas S7-02.
3. Buka `/tidak-ada`: halaman 404 ramah, dan sumber halamannya memuat `<meta name="robots" content="noindex, nofollow">`.

### 1.4 Tes dan commit (5 menit)

```bash
vendor/bin/pest tests/Unit/JsonLdTest.php tests/Feature/SeoMetaTest.php
vendor/bin/pint && git add -A
git commit -m "feat: SEO teknis, Open Graph, JSON-LD, dan noindex pada halaman galat"
```

**Cek selesai S5-01**
- [ ] Judul dan deskripsi unik di 10 surat (tes lulus)
- [ ] Tiga jenis JSON-LD valid di halaman surat; FAQPage hilang bila FAQ kosong
- [ ] 404, 429, 419 bernoindex

---

## 2. S5-04 Halaman statis (0,75 jam)

### 2.1 Isi dan keputusan (20 menit)

Empat halaman Blade di `resources/views/pages/`, rute `Route::view` bernama `page.tentang`, `page.kontak`, `page.privacy`, `page.terms`. Nilai dinamis (nama situs, email, pengelola, tanggal pembaruan, masa simpan log) dibaca dari `config/site.php`.

| Halaman | Isi pokok |
|---|---|
| Tentang | Apa situs ini, mengapa dibuat, apa yang tersedia, prinsip (privasi, tanpa akun, iklan tidak mengganggu), batasan (bukan nasihat hukum). Nama pengelola tampil hanya bila `SITE_OWNER` diisi |
| Kontak | Email (tautan `mailto`), apa yang boleh dan tidak boleh dikirim (jangan kirim NIK atau isian lengkap), waktu balasan. Tanpa formulir kontak, jadi tidak ada data yang disimpan |
| Kebijakan Privasi | Ringkasan, isian surat, data teknis, cookie, pihak ketiga, dasar pemrosesan, hak pengguna, anak-anak, keamanan, perubahan, kontak |
| Syarat Penggunaan | Sifat layanan, tanggung jawab pengguna, penggunaan wajar, hak kekayaan intelektual, tanpa jaminan, batas tanggung jawab, hukum Indonesia |

### 2.2 Pernyataan privasi adalah komitmen teknis (penting, 20 menit)

Kebijakan Privasi membuat pernyataan yang harus **benar** di produksi. Periksa setiap baris ini dan sesuaikan teks atau sistemnya:

| Pernyataan di halaman | Harus benar karena | Dipastikan di |
|---|---|---|
| Isian tidak disimpan di basis data, berkas, atau log | Controller PDF dan Livewire tidak menulis isian; pelacak galat tidak boleh merekam isi permintaan `data` | Hari 7 (konfigurasi Sentry atau Nightwatch) |
| Log kunjungan disimpan sekitar 30 hari | Rotasi log server diatur sesuai `SITE_LOG_RETENTION_DAYS` | Hari 7 (server) |
| Koneksi terenkripsi (HTTPS) | HTTPS aktif | Hari 7 |
| Pembatasan jumlah unduhan | Rate limiter hari 4 aktif | Sudah ada |
| Layanan jaringan "misalnya Cloudflare" | Hapus kata itu bila Anda tidak memakai Cloudflare | Hari 7 |
| Google AdSense dan Analytics hanya setelah persetujuan | `consent.js` dan konfigurasi `.env` | Langkah 6 hari ini |
| Pilihan cookie tersimpan sekitar enam bulan | `CONSENT_TTL_MS` = 180 hari | Sudah ada |

Teks ini disusun berdasarkan cara kerja aplikasi saat ini, bukan nasihat hukum. **Minta peninjauan ahli hukum atau praktisi privasi sebelum peluncuran**, terutama kaitannya dengan Undang-Undang Pelindungan Data Pribadi. Perbarui `SITE_LEGAL_UPDATED` setiap teks berubah.

### 2.3 Tes dan commit (5 menit)

```bash
vendor/bin/pest tests/Feature/StaticPagesTest.php
vendor/bin/pint && git add -A
git commit -m "feat: halaman Tentang, Kontak, Kebijakan Privasi, dan Syarat Penggunaan"
```

**Cek selesai S5-04**
- [ ] Empat halaman terbuka, satu H1 masing-masing, ber-canonical
- [ ] `SITE_CONTACT_EMAIL` sudah alamat nyata
- [ ] Tabel pernyataan privasi di atas dicatat sebagai pekerjaan hari 7

---

## 3. S5-02 Sitemap dan robots.txt (0,5 jam)

### 3.1 Yang dihasilkan (10 menit)

- **`/sitemap.xml`**: beranda, kategori yang punya surat terbit, setiap surat terbit, dan empat halaman statis. Surat draf dan kategori kosong tidak masuk. `<lastmod>` hanya diisi bila datanya akurat (tanggal pembaruan surat atau kategori); halaman statis tanpa `lastmod`. Hanya `loc` dan `lastmod` karena Google mengabaikan `changefreq` dan `priority`.
- **`/robots.txt`**: di produksi `Allow: /`, `Disallow: /livewire/`, `Disallow: /ads/`, dan tautan ke sitemap; di lingkungan lain `Disallow: /` agar staging dan lokal tidak terindeks. Itulah sebabnya `public/robots.txt` bawaan harus dihapus (langkah 0).

### 3.2 Periksa (15 menit)

```bash
curl -s http://localhost:8000/sitemap.xml | head -20
curl -s http://localhost:8000/robots.txt            # lokal: Disallow: /
APP_ENV=production php artisan tinker --execute="echo app(App\Services\Seo\RobotsTxt::class)->build(true, 'https://contoh.id/sitemap.xml');"
```

Periksa bahwa semua URL di sitemap **absolut dan berskema benar**. Di belakang proxy atau Cloudflare tanpa konfigurasi trusted proxies, Laravel dapat menghasilkan `http://` padahal situs berjalan di `https://`, dan itu juga merusak canonical. Atur `APP_URL` dengan skema `https` dan konfigurasikan trusted proxies di hari 6 atau 7; catat sebagai tugas.

### 3.3 Tes dan commit (5 menit)

```bash
vendor/bin/pest tests/Unit/SitemapBuilderTest.php tests/Unit/RobotsTxtTest.php tests/Feature/SitemapTest.php tests/Feature/RobotsTest.php
vendor/bin/pint && git add -A
git commit -m "feat: sitemap XML dan robots.txt dinamis"
```

Pengiriman sitemap ke Google Search Console adalah tugas S7-02 (hari 7), setelah domain tayang. Sitemap dihasilkan per permintaan; cache dan invalidasinya di hari 6.

**Cek selesai S5-02**
- [ ] Sitemap valid dan berisi 18 URL (1 beranda, 3 kategori, 10 surat, 4 halaman statis)
- [ ] Di lokal, robots.txt menutup semua; di produksi (simulasi) mengizinkan dan menautkan sitemap

---

## 4. S5-06 Tautan internal (0,5 jam)

### 4.1 Aturan (10 menit)

- **Surat terkait** (`LetterType::relatedLetters(4)`): surat dari kategori yang sama lebih dulu, lalu dilengkapi dari kategori lain, urut judul sehingga hasilnya stabil (penting untuk cache hari 6), hanya surat terbit. Tampil sebagai kartu dengan teks tautan berupa judul surat yang deskriptif.
- **Footer** menautkan semua kategori dan halaman statis di setiap halaman. Query kategori dibungkus `try/catch` agar halaman galat tidak ikut rusak bila database bermasalah.
- **Dalam panduan**, tautan Markdown relatif seperti `[surat izin sakit](/surat-izin-sakit)`. Tes memastikan semua tautan menuju surat yang ada dan tidak menuju diri sendiri.

### 4.2 Uji manual dan tes (15 menit)

Buka beberapa halaman surat dan klik tautan terkait; pastikan tidak ada yang menuju 404. Lalu:

```bash
vendor/bin/pest tests/Feature/RelatedLettersTest.php
vendor/bin/pint && git add -A
git commit -m "feat: tautan internal surat terkait dan footer kategori"
```

### 4.3 Catatan (5 menit)

Pada Rilis 2, tabel `article_letter_type` akan menambahkan tautan antara artikel panduan dan surat; struktur komponen `related-letters` sudah siap menampungnya.

**Cek selesai S5-06**
- [ ] Setiap halaman surat menampilkan empat surat terkait yang valid
- [ ] Tidak ada tautan yang mengarah ke surat draf

---

## 5. S5-03 Panduan, contoh, dan FAQ untuk 10 surat (2 jam)

PRD 11.2 mensyaratkan tiap halaman memuat: alat, penjelasan kapan surat dipakai, panduan langkah menulis, 1 sampai 2 contoh hasil, tips dan kesalahan umum, serta FAQ, dan semuanya **orisinal dan bermanfaat, bukan teks tipis** (risiko AdSense menolak karena konten tipis, PRD 15).

### 5.1 Struktur konten (10 menit)

Setiap surat punya satu berkas `database/content/letters/{slug}.php`:

```php
return [
    'guide' => <<<'MD'
### Kapan surat ini dipakai
### Cara menulis surat ini
### Tips dan kesalahan umum
### Yang perlu disiapkan sebelum mengisi formulir
MD,
    'faqs' => [ ['question' => '...?', 'answer' => '...'], /* 5 butir */ ],
];
```

- Hanya heading level 3 (`###`); H2 "Panduan menulis ..." ditambahkan oleh tampilan.
- Markdown dirender aman: HTML mentah dibuang dan tautan berbahaya ditolak.
- **Contoh surat** otomatis dirender dari data fiktif (`format_options['example']`), bukan ditulis ulang di panduan. Seeder mengisinya dari `sample()` tiap surat, sehingga contoh selalu sama dengan perilaku alat. NIK contoh sengaja `1234567890123456`, jelas fiktif.
- Seeder memuat berkas ini ke `guide_content` dan tabel `faqs` (idempoten: `migrate:fresh --seed` atau `db:seed` berulang aman).

### 5.2 Baca dan tinjau setiap surat (1 jam 15 menit, sekitar 7 menit per surat)

Konten **ditulis berbantuan AI dan wajib ditinjau manusia** sebelum diterbitkan. Untuk tiap surat: jalankan `php artisan db:seed`, buka halamannya, baca dari atas ke bawah, lalu centang:

- [ ] Akurat dan tidak menyesatkan; klaim berisiko sudah diverifikasi (tabel di bawah)
- [ ] Orisinal untuk situs ini: bahasa Anda sendiri, bukan salinan dari situs lain
- [ ] Tidak memberi nasihat hukum; surat berisiko hukum memuat penafian (diuji untuk kuasa dan pernyataan)
- [ ] Bahasa Indonesia baku, nada sopan, tanpa janji berlebihan
- [ ] Langkah di panduan cocok dengan kolom di formulir
- [ ] Contoh surat yang tampil (data fiktif) benar dan satu halaman

**Klaim yang perlu Anda verifikasi sendiri:**

| Klaim | Surat | Cara memverifikasi |
|---|---|---|
| Materai Rp10.000 untuk dokumen tertentu | Kuasa, Pernyataan | Periksa tarif bea meterai yang berlaku di situs resmi Direktorat Jenderal Pajak dan syarat instansi yang relevan; teks sudah dibuat sebagai "banyak instansi meminta", bukan kewajiban mutlak |
| Pemberitahuan resign sekitar 30 hari | Pengunduran diri | Teks menyatakan bergantung perjanjian kerja dan peraturan perusahaan; pastikan Anda nyaman dengan redaksinya |
| Kuasa tertentu mungkin perlu notaris | Kuasa | Dibuat umum dan disertai penafian; tambahkan sumber bila ingin lebih tegas |
| Alur RT, RW, lalu kelurahan | Keterangan domisili | Teks menyebut ketentuan berbeda antardaerah; cocokkan dengan kebiasaan di wilayah Anda |
| Aturan surat dokter dan izin sekolah | Izin sekolah, Izin sakit | Teks menyatakan bergantung aturan sekolah; wajar bila tidak diubah |
| Waktu pengajuan magang (1 sampai 3 bulan) | Magang | Saran umum; sesuaikan dengan pengalaman Anda |

Catat setiap revisi langsung di berkas konten, lalu jalankan ulang seeder.

### 5.3 Jaminan kualitas otomatis (15 menit)

```bash
vendor/bin/pest tests/Unit/LetterContentTest.php tests/Feature/ContentSeedTest.php
```

Tes memeriksa untuk setiap surat: empat bagian wajib ada; panjang panduan minimal 280 kata; 4 sampai 8 FAQ lengkap (pertanyaan berakhiran `?`); tidak ada `TODO`, `{{`, atau HTML; tautan internal menuju surat yang ada; tidak ada pertanyaan FAQ atau panduan yang sama antarsurat (halaman yang berisi teks ganda berisiko dianggap konten tipis); penafian hukum pada kuasa dan pernyataan; hasil render menampilkan contoh, panduan, dan FAQ; HTML mentah dan `javascript:` dibuang dari panduan.

Tes ini menjaga batas bawah kualitas, bukan kebenaran isi; kebenaran tetap tanggung jawab peninjauan manual di atas.

### 5.4 Prompt untuk menulis konten surat berikutnya (Sprint 2), 10 menit

> Konteks: situs pembuat surat berbahasa Indonesia. Berikut satu berkas konten yang sudah ditinjau (lampirkan `surat-kuasa.php`) dan definisi surat baru (lampirkan kelas definisinya). Tugas: tulis berkas konten untuk `surat-xxx` dengan struktur sama: panduan dengan heading level 3 "Kapan surat ini dipakai", "Cara menulis surat ini", "Tips dan kesalahan umum", dan "Yang perlu disiapkan sebelum mengisi formulir", minimal 280 kata; lima FAQ dengan pertanyaan berakhiran tanda tanya dan jawaban 15 sampai 60 kata. Aturan: orisinal, bahasa Indonesia baku, tanpa nasihat hukum (beri penafian bila surat berisiko hukum), tautan internal hanya dalam bentuk `[teks](/slug-surat-yang-ada)`, tanpa HTML. Untuk klaim yang bergantung aturan instansi atau perusahaan, tulis "bergantung ketentuan..." bukan angka pasti.

### 5.5 Commit (5 menit)

```bash
vendor/bin/pint && git add -A
git commit -m "feat: panduan, contoh, dan FAQ untuk 10 jenis surat"
```

**Cek selesai S5-03**
- [ ] Kesepuluh surat ditinjau manual; revisi tercatat
- [ ] Tes konten dan seed lulus
- [ ] Anda membaca ulang halaman untuk memastikan kesan "bermanfaat", bukan "diisi asal"

---

## 6. S5-05 Banner cookie dan slot iklan (0,75 jam)

### 6.1 Alur persetujuan (15 menit)

| Keadaan | Perilaku |
|---|---|
| Iklan dan analitik belum dikonfigurasi (keadaan sekarang) | Banner berupa informasi: hanya cookie esensial, satu tombol "Mengerti". Tidak ada slot iklan dan tidak ada skrip pihak ketiga |
| Dikonfigurasi, belum memilih | Banner "Tolak" dan "Terima" tampil. Slot iklan (bila ada) disembunyikan. Tidak ada skrip pihak ketiga yang dimuat |
| "Tolak" | Tidak ada skrip pihak ketiga. Pilihan disimpan 180 hari |
| "Terima" | GA4 dimuat bila `GA4_ID` valid. Iklan dimuat hanya bila `GET /ads/eligibility` menjawab layak |
| Berubah dari "Terima" menjadi "Tolak" | Halaman dimuat ulang karena skrip yang sudah termuat tidak bisa dicabut |
| Tanpa JavaScript | Banner tidak tampil dan tidak ada skrip pihak ketiga yang berjalan (aman) |
| "Pengaturan cookie" di footer | Membuka kembali banner |

**Kelayakan iklan.** `AdPolicy` menolak EEA (27 anggota UE ditambah Islandia, Liechtenstein, Norwegia), Inggris, Swiss, dan negara yang tidak diketahui (aman secara bawaan). Negara dibaca dari header `CF-IPCountry` Cloudflare. Konsekuensinya: **di luar Cloudflare iklan tidak pernah tampil** (header tidak ada). Itu disengaja agar tidak ada iklan ke wilayah yang butuh CMP bersertifikat. Endpoint ini tidak di-cache sehingga halaman surat tetap bisa di-cache penuh (hari 6).

**Slot iklan.** `<x-ad-slot />` hanya dirender bila `ADSENSE_CLIENT` dan `ADSENSE_SLOT_CONTENT` terisi. Posisinya tepat di bawah alat dan di atas contoh surat; tinggi minimal 280 px dicadangkan agar iklan yang terlambat dimuat tidak menggeser tata letak. Tes memastikan slot tidak ada di formulir, pratinjau, PDF, beranda, maupun halaman statis (PRD 11.3).

### 6.2 Uji manual dengan ID palsu (20 menit)

Tambahkan ke `.env` sementara, lalu `php artisan config:clear`:

```env
ADSENSE_CLIENT=ca-pub-1234567890123456
ADSENSE_SLOT_CONTENT=5551234567
GA4_ID=G-TEST123456
```

Dengan DevTools tab Network (centang "Preserve log") dan hapus kunci `sk_consent` di Application, Local Storage:

1. Muat `/surat-izin-sakit`: banner tampil; **tidak ada** permintaan ke `googlesyndication.com` atau `googletagmanager.com`; slot iklan tersembunyi.
2. Klik "Tolak": banner hilang; masih tidak ada permintaan pihak ketiga; muat ulang, banner tidak muncul lagi.
3. Hapus `sk_consent`, muat ulang, klik "Terima": ada permintaan ke `googletagmanager.com` (GA4). Permintaan ke iklan hanya terjadi bila jawaban kelayakan `true`. Karena lokal tidak lewat Cloudflare, jawabannya `false`; simulasikan dengan `curl`:

```bash
curl -s -H "CF-IPCountry: ID" http://localhost:8000/ads/eligibility   # {"eligible":true}
curl -s -H "CF-IPCountry: DE" http://localhost:8000/ads/eligibility   # {"eligible":false}
curl -s http://localhost:8000/ads/eligibility                          # {"eligible":false}
```

4. Pada "Terima" dengan banner tersedia: klik "Pengaturan cookie" di footer, pilih "Tolak": halaman dimuat ulang tanpa skrip pihak ketiga.
5. Keyboard saja: banner dapat dijangkau dan tombolnya terlihat fokusnya; ukuran target minimal 44 px.
6. Kosongkan lagi nilai `.env` setelah uji (jangan commit ID palsu).

### 6.3 Tes dan commit (10 menit)

```bash
npm run test:js
vendor/bin/pest tests/Unit/AdPolicyTest.php tests/Feature/CookieAndAdsTest.php
npm run build
vendor/bin/pint && git add -A
git commit -m "feat: banner cookie, kelayakan iklan per negara, dan slot AdSense dengan ruang tetap"
```

### 6.4 Catatan kepatuhan dan AdSense (tidak dikerjakan hari ini, 5 menit)

- Pengajuan AdSense menunggu 15 sampai 20 halaman berkualitas terindeks (PRD 11.3); kesepuluh surat baru separuhnya. Jadwalkan setelah Sprint 2.
- Setelah AdSense disetujui: periksa pengaturan "Privasi dan pesan" di akun AdSense, dan tambahkan `ads.txt` di akar situs (Google menyediakan barisnya di akun AdSense).
- Banner ini adalah persetujuan sederhana untuk pengunjung Indonesia dan dunia di luar EEA, Inggris, dan Swiss. Untuk menayangkan iklan ke wilayah itu, pasang CMP bersertifikat Google.
- Analitik: GA4 dimuat hanya setelah persetujuan. Bila nanti beralih ke analitik tanpa cookie (mis. Plausible), keputusan persetujuan dapat disederhanakan; putuskan di S7-02.

**Cek selesai S5-05**
- [ ] Sebelum "Terima", tidak ada permintaan ke domain pihak ketiga
- [ ] "Tolak" bertahan 180 hari dan dapat diubah dari footer
- [ ] Slot iklan hanya muncul di halaman surat saat dikonfigurasi
- [ ] Nilai `.env` uji sudah dikosongkan

---

## 7. S5-07 Cadangan dan penutup (0,5 jam)

```bash
composer check
npm run test:js
npm run build
git push
```

Tambahkan langkah ini ke `.github/workflows/ci.yml` setelah `npm run build` bila ingin CI menjalankan uji JavaScript:

```yaml
      - name: Uji JavaScript
        run: npm run test:js
```

Lalu:

- [ ] Jalankan Lighthouse (mobile) di `/`, `/surat-izin-sakit`, dan `/tentang`; **catat** skor SEO, Accessibility, dan Performance sebagai pembanding hari 6. Skor SEO yang ditargetkan di atas 90 harusnya sudah tercapai; perhatikan peringatan "tautan tidak dapat dirayapi" dan ukuran target sentuh.
- [ ] Periksa hari ini: tidak ada halaman yang menampilkan teks contoh seperti `halo@suratkilat.example`.
- [ ] CI hijau; Definition of Done terpenuhi (360 px dan desktop; teks Indonesia baku; tidak ada isian pengguna tersimpan).
- [ ] Catat realisasi jam per tugas untuk retrospektif hari 7.

Jumlah tes yang ditambahkan hari ini: 25 tes unit PHP (dataset memperbanyak kasusnya), 10 tes JavaScript, dan 43 tes Feature baru.

---

## Bila waktu mepet

Cadangan hari ini 0,5 jam. Urutan pemangkasan (selaras Rencana Sprint bagian 7: "halaman statis singkat, panduan SEO ringkas"):

1. Persingkat Kebijakan Privasi dan Syarat Penggunaan, tetapi pertahankan pernyataan privasi, cookie, dan penafian hukum; jangan menghapusnya.
2. Kurangi FAQ menjadi 4 butir per surat (tes membolehkan) dan tinjau 5 surat paling utama sepenuhnya dulu; sisanya ditinjau di hari 7 (S7-03).
3. Tunda uji manual banner dengan ID palsu; tes otomatis sudah memeriksa logika intinya.
4. Tunda `ContentSeedTest` dan `RelatedLettersTest` ke awal hari 6.

Jangan dipangkas: sitemap dan robots.txt (FR-08), pernyataan privasi yang benar, dan kelayakan iklan per negara.

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| `Route [page.tentang] not defined` | `routes/web.php` lama masih terpakai; salin versi baru dan jalankan `php artisan route:clear` |
| Halaman panduan tanpa gaya (heading dan daftar polos) | Plugin typography belum terpasang: `npm install -D @tailwindcss/typography`, pastikan `@plugin "@tailwindcss/typography";` ada di `app.css`, lalu `npm run build` |
| `/robots.txt` menampilkan isi bawaan Laravel | `public/robots.txt` belum dihapus |
| Sitemap dan canonical memakai `http://` padahal situs `https://` | Belakang proxy tanpa trusted proxies; atur `APP_URL` dan trusted proxies (hari 6 atau 7) |
| `Vite manifest not found` di halaman | Jalankan `npm run build`, atau gunakan `npm run dev`; tes Feature sudah memakai `withoutVite()` |
| Galat `Class "Barryvdh\..."` atau modul tidak ditemukan setelah menghapus `bootstrap.js` | `resources/js/app.js` lama masih mengimpor `./bootstrap`; salin `app.js` baru |
| `npm run test:js` gagal dengan "Cannot find module" | Jalankan dari akar proyek; pola glob harus diberi tanda kutip seperti di `package.json.tambahan` |
| Banner cookie tidak pernah tampil | Pilihan lama tersimpan di `localStorage` (`sk_consent`); hapus. Atau `SITE_COOKIE_BANNER=false` |
| Banner tidak bisa ditutup | JavaScript tidak termuat; cek Console dan pastikan `npm run build` sukses |
| Slot iklan tidak muncul | Wajar bila `ADSENSE_CLIENT` atau `ADSENSE_SLOT_CONTENT` kosong, belum menyetujui, atau negara tidak layak (lokal tanpa Cloudflare) |
| Tes `ContentSeedTest` gagal pada jumlah FAQ | Seeder belum dijalankan ulang setelah konten diubah; `migrate:fresh --seed` |
| Tes konten gagal "panjang panduan" | Panduan kurang dari 280 kata; tambahkan isi yang bermanfaat, bukan pengisi |
| Halaman 404 menampilkan error footer | Database tidak tersedia; footer sudah dibungkus `try/catch`, periksa koneksi database |
| `Attribute [title] ...` galat pada halaman statis | Atribut komponen dengan `{{ }}`; di paket ini sudah diganti atribut terikat (`:title`). Gunakan pola yang sama untuk halaman baru |

## Catatan untuk hari-hari berikut

- **Hari 6 (kualitas, performa, keamanan):** (1) cache halaman surat dan sitemap, dengan invalidasi saat konten berubah (seeder atau admin Rilis 3), pastikan `/ads/eligibility` dan POST PDF tidak ikut di-cache; (2) trusted proxies agar rate limit dan URL absolut benar; (3) CSP: JSON-LD aman, tetapi banner memakai `fetch` ke domain sendiri dan memuat skrip Google hanya setelah persetujuan; sebelum menyusun CSP, daftarkan `pagead2.googlesyndication.com` dan `www.googletagmanager.com` bila iklan atau analitik dipakai, dan ingat catatan Alpine inline dari hari 3; (4) JavaScript situs kini hanya `consent.js` ditambah Alpine dan Livewire pada halaman surat; pertahankan itu.
- **Hari 7 (rilis):** isi `SITE_CONTACT_EMAIL`, `SITE_OWNER` bila perlu, dan `SITE_LEGAL_UPDATED` dengan tanggal peluncuran; atur rotasi log sesuai `SITE_LOG_RETENTION_DAYS`; pastikan pelacak galat tidak merekam `data`; kirim sitemap di Search Console (S7-02) dan uji Rich Results pada URL yang tayang; hapus kata "Cloudflare" dari Kebijakan Privasi bila tidak dipakai.
- **Sprint 2:** tambah surat hingga 20 lebih dan artikel panduan, menuju 15 sampai 20 halaman berkualitas untuk AdSense; gambar Open Graph 1200 x 630; pertimbangkan CMP bersertifikat bila ingin iklan ke EEA, Inggris, dan Swiss.
