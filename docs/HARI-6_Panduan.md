# Panduan Hari 6: Kualitas (6 jam)

Sprint 1 SuratKilat, MVP Rilis 1. Acuan: Rencana Sprint bagian 4 dan 5, PRD 9 (non-fungsional), 10.6 (caching dan performa), 10.7 (keputusan UI), 12 (keamanan dan privasi), 13 (pengujian), serta Definition of Done.

**Prasyarat:** Hari 1 sampai 5 selesai (10 surat, PDF, SEO, konten, banner cookie; CI hijau).

**Hasil akhir hari ini:** responsif dan aksesibel (diperiksa otomatis dan manual), cache dan anggaran performa, header keamanan dengan CSP dalam mode Report-Only, pembatas laju di semua permukaan publik, dan suite tes yang mencakup setiap halaman surat serta alur utama di browser.

## Empat temuan yang membentuk paket ini

1. **Cache halaman penuh tidak boleh dipakai untuk halaman surat.** Halaman itu memuat token CSRF per sesi (form PDF dan skrip Livewire); meng-cache-nya membagikan token ke pengunjung lain dan merusak unduhan. Maka cache penuh hanya untuk halaman bebas token (beranda, kategori, statis), dengan pemeriksaan isi sebagai pengaman, dan halaman surat memakai cache potongan (Markdown panduan, kategori di footer, sitemap).
2. **CSP ketat dan Alpine standar saling bertentangan.** Alpine mengompilasi ekspresi dengan `new Function`, sehingga CSP ketat butuh `'unsafe-eval'`. Livewire 4 menyediakan mode `csp_safe` (build Alpine aman-CSP), tetapi mode itu membatasi bentuk ekspresi, dan templat kita memakai ternary dan beberapa pernyataan di `@click`. Paket ini memilih jalan aman: `'unsafe-eval'` hanya di halaman surat, mode Report-Only dulu, dan `csp_safe` sebagai pekerjaan Sprint 2.
3. **AdSense tidak mendukung CSP berbasis daftar domain.** Google hanya mendukung kebijakan strict berbasis nonce dengan `'strict-dynamic'`, dan nonce harus ada di setiap tag skrip. Itu tidak cocok dengan HTML yang di-cache. Karena itu, bila `ADSENSE_CLIENT` diisi, CSP otomatis tetap Report-Only dan tidak pernah di-enforce. Rencana nonce adalah pekerjaan Sprint 2, sebelum AdSense diaktifkan.
4. **Dari hasil perhitungan, hanya satu pasangan warna yang gagal kontras:** teks "Iklan" pada slot (`/50` memberi 3,23:1; kini `/70` memberi 6,03:1). Seluruh pasangan tema lain lolos 4,5:1. Dua hal lain yang ditemukan lewat pencarian di kode: `onclick` inline di halaman 429 dan 419 (melanggar CSP) dan pola `role="tab"` tanpa navigasi panah (tidak sesuai ARIA). Keduanya diperbaiki.

## Cara kerja (baca dulu, 10 menit)

```
Permintaan ──► SecurityHeaders (global)
                 ├─ nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy
                 ├─ HSTS            (produksi + HTTPS saja)
                 └─ CSP             (mode off | report-only | enforce; AdSense aktif ⇒ tetap report-only)
            ──► CachePublicPage     (hanya /, /kategori/*, halaman statis; tolak isi bertoken)
            ──► Controller
                 └─ PageCache::remember(...)   Markdown panduan, kategori footer, sitemap  (kunci memuat "versi")

Perubahan konten (model disimpan atau dihapus, seeder, `php artisan pages:flush`) ⇒ versi baru ⇒ semua cache lama tak terpakai.

Pembatas laju:  POST /{surat}/pdf  10/menit+60/jam    POST /livewire/update  300/menit+6000/jam
                POST /csp-report   30/menit            GET /ads/eligibility   60/menit

Tes:  PHP unit (murni) ─ PHP fitur (HTTP) ─ node --test (JS, kontras tema) ─ Playwright (browser, axe) ─ Lighthouse
```

## Ringkasan jadwal

Total 6 jam. Seluruh berkas disalin sekali di langkah 0 (diambil dari S6-05); setiap tugas berisi pemahaman, konfigurasi, uji, dan commit.

| Urutan | Tugas | Jam | Hasil |
|---|---|---|---|
| 0 | Persiapan dan salin berkas | 0,25 (dari S6-05) | Semua berkas terpasang, aplikasi jalan |
| 1 | S6-01 Responsif dan aksesibilitas | 1,5 | Perbaikan, lint HTML, tes kontras, uji manual |
| 2 | S6-02 Performa | 1,5 | Cache dua tingkat, anggaran query, Nginx, Lighthouse |
| 3 | S6-03 Keamanan | 0,5 | Header, CSP Report-Only, pembatas laju, audit dependensi |
| 4 | S6-04 Tes fitur dan E2E | 1,5 | Suite fitur lengkap dan spesifikasi Playwright |
| 5 | S6-05 Perbaikan dan perapian | 0,75 | Semua tes hijau, daftar temuan, catatan hari 7 |

S6-05 total 1 jam (0,75 + 0,25 langkah 0) sesuai rencana.

## Isi paket file

Berkas bertanda (menimpa) menggantikan versi hari sebelumnya.

```
# Keamanan
app/Services/Security/CspPolicy.php
app/Http/Middleware/SecurityHeaders.php
app/Http/Controllers/CspReportController.php
config/security.php
bootstrap-app.php.tambahan                         catatan perubahan bootstrap/app.php
# Performa
app/Services/Performance/PageCache.php
app/Http/Middleware/CachePublicPage.php
app/Console/Commands/FlushPageCache.php            php artisan pages:flush
config/performance.php
app/Providers/AppServiceProvider.php               (menimpa; pembatas Livewire, observer cache)
routes/web.php                                     (menimpa; cache halaman publik, /csp-report)
app/Http/Controllers/{LetterType,Sitemap}Controller.php   (menimpa; cache potongan, tanda CSP)
database/seeders/LetterTypeSeeder.php              (menimpa; kosongkan cache di akhir)
# Aksesibilitas dan form
app/Services/Letter/{FieldDefinition,FieldSchemaBuilder}.php   (menimpa; maxLength, inputMode, autocomplete)
database/seeders/Letters/Fields.php                (menimpa)
database/seeders/Letters/Surat{IzinKerja,IzinSakit,LamaranKerja,PengunduranDiri,PermohonanCuti,PengajuanMagang,Pernyataan}.php   (menimpa; autocomplete)
resources/views/components/{letter-field,letter-document,ad-slot,site-footer}.blade.php   (menimpa)
resources/views/livewire/letter-generator.blade.php + letter-generator/{form,preview}.blade.php   (menimpa)
resources/views/letters/show.blade.php, errors/{429,419}.blade.php   (menimpa)
resources/js/{app,actions}.js                      (app.js menimpa)
# Tes dan perkakas
tests/Unit/{CspPolicy,HtmlAudit,FieldAttributes}Test.php
tests/Support/HtmlAudit.php
tests/Feature/{SecurityHeaders,CspReport,PageCache,AccessibilityLint,QueryBudget}Test.php
tests/js/{actions,contrast}.test.mjs
tests/e2e/{helpers,alur-utama,responsif,aksesibilitas,cookie-dan-keamanan}.spec.js  (helpers.js)
playwright.config.js, lighthouserc.json
.github/workflows/{ci,e2e}.yml                     (ci.yml menimpa)
# Konfigurasi server dan dokumen
docs/server/nginx.conf.contoh, .env.production.example, package.json.tambahan, .gitignore.tambahan
docs/adr/0006-kualitas-performa-dan-keamanan.md
```

**Status pengujian paket ini (jujur):**

- **Sudah dijalankan di sandbox:** 262 kasus tes unit PHP lulus (29 kasus baru hari ini: pembangun CSP, penguji HTML aksesibilitas `HtmlAudit` dengan fixture baik dan buruk, atribut form dari skema), dan 32 tes JavaScript lulus (22 baru: aksi tombol, dan kontras seluruh pasangan warna tema yang dibaca langsung dari `app.css`, ditambah pemeriksaan bahwa tidak ada teks sekunder di bawah opasitas 70%). Seluruh berkas PHP dan JavaScript lolos pemeriksaan sintaks. Hasil hitung kontras di atas berasal dari perhitungan itu.
- **Belum pernah dijalankan:** 38 tes Feature baru (header, laporan CSP, cache, lint aksesibilitas pada halaman nyata, anggaran query), middleware, provider, dan seluruh spesifikasi Playwright (butuh browser; sandbox tidak dapat mengunduhnya). Lighthouse, konfigurasi Nginx, dan perilaku CSP di browser juga belum diuji. **Perlakukan semuanya sebagai kode yang sudah ditinjau tetapi belum dieksekusi.** Hasil pertama di mesin Anda sangat mungkin menemukan masalah nyata (itulah fungsi S6-05); jangan mengubah tes agar hijau sebelum memahami temuannya.
- **Hal yang sengaja tidak dilakukan karena tidak dapat diverifikasi:** `livewire.csp_safe` dan pemindahan Alpine ke `Alpine.data` (Sprint 2), serta CSP berbasis nonce untuk iklan.
- Fakta eksternal (AdSense hanya mendukung CSP strict berbasis nonce; opsi `csp_safe` Livewire 4) diverifikasi lewat pencarian hari ini; periksa dokumentasi versi yang Anda pasang.

---

## Langkah 0. Persiapan dan salin berkas (15 menit)

```bash
git checkout -b hari-6                                   # opsional
npm install -D @playwright/test @axe-core/playwright @lhci/cli
npx playwright install --with-deps chromium              # unduh browser uji (butuh internet, sekali saja)
```

Tambahkan skrip di `package.json` (lihat `package.json.tambahan`) dan baris di `.gitignore` (lihat `.gitignore.tambahan`). Salin seluruh isi paket ke proyek. Terapkan perubahan `bootstrap/app.php` sesuai `bootstrap-app.php.tambahan` (dua baris wajib: `append(SecurityHeaders::class)` dan `validateCsrfTokens(except: ['csp-report'])`).

```bash
php artisan config:clear && php artisan view:clear && php artisan route:clear
php artisan migrate:fresh --seed
npm run build
composer run dev
```

Tambahkan ke `.env` untuk pengembangan: `PAGE_CACHE=false` dan `CSP_MODE=off` (bawaan). Untuk menguji, ubah sementara sesuai langkah berikutnya.

Jalankan semua tes sekali sebagai garis dasar sebelum menyentuh apa pun:

```bash
composer check && npm run test:js
```

Catat apa yang gagal: itu daftar kerja S6-05.

---

## 1. S6-01 Responsif dan aksesibilitas (1,5 jam)

### 1.1 Perbaikan yang sudah dibuat (15 menit membaca)

| Temuan | Perbaikan | Mengapa |
|---|---|---|
| `role="tablist"/"tab"/"tabpanel"` tanpa navigasi panah | Grup tombol pengalih (`aria-pressed`), panel berlabel judulnya (`aria-labelledby="judul-formulir"` dan `"judul-pratinjau"`) | Pola tab ARIA menuntut tombol panah dan `tabindex` berpindah; pengalih biasa lebih sederhana dan benar |
| Teks "Iklan" opasitas 50% (kontras 3,23:1) | Opasitas 70% (6,03:1) | WCAG 1.4.3 menuntut 4,5:1 |
| `style="white-space: pre-line"` pada pratinjau | Kelas Tailwind `whitespace-pre-line` | Menghilangkan atribut gaya inline |
| `onclick` di halaman 429 dan 419 | `data-action="history-back"` dan `"reload"` dengan penangan di `actions.js` yang hanya mengenali nilai terdaftar | Kompatibel dengan CSP |
| Kolom form tanpa batas panjang dan papan ketik | `maxlength` dari aturan `max:N`, `inputmode` (`email`, `numeric`, `tel`) dari aturan | UX ponsel dan mengurangi galat |
| Tanpa `autocomplete` | Token `name`, `email`, `tel`, `street-address`, `bday` pada data milik pengisi sendiri | WCAG 1.3.5 (Identify Input Purpose) |

Aturan `autocomplete`: hanya data milik pengisi. Pada surat yang diisi untuk orang lain (izin sekolah oleh wali, kuasa, domisili oleh pengurus RT) tidak dipasang, supaya peramban tidak mengisi data yang salah. Tes memastikannya.

### 1.2 Kontras warna (hasil perhitungan)

`tests/js/contrast.test.mjs` membaca token warna dari `resources/css/app.css` lalu menghitung rasio untuk 16 pasangan yang benar-benar dipakai.

| Pasangan | Rasio | Keterangan |
|---|---|---|
| Teks utama pada latar putih dan abu | 16,4 dan 15,0 | |
| Teks sekunder `/80` dan `/70` | 8,6 sampai 5,8 | Batas bawah yang dipakai tampilan: 70% |
| Biru primer pada putih dan pada abu | 9,6 dan 8,8 | Tombol dan judul |
| Biru sekunder pada putih dan pada abu | 5,75 dan 5,26 | Teks jumlah surat |
| Kuning aksen dengan teks gelap | 9,2 | |
| Merah galat pada putih dan abu | 6,5 dan 6,0 | |
| Teks sekunder `/50` | **3,23 (gagal)** | Sudah dihapus dari tampilan; tes mencegah muncul lagi |

Catatan: opasitas diperkirakan dengan pencampuran sRGB, sedikit berbeda dari pencampuran warna Tailwind v4. Margin pada daftar di atas cukup besar, tetapi axe dan Lighthouse di browser tetap pemeriksa akhir.

### 1.3 Pemeriksaan otomatis (20 menit)

```bash
vendor/bin/pest tests/Unit/HtmlAuditTest.php tests/Unit/FieldAttributesTest.php
vendor/bin/pest tests/Feature/AccessibilityLintTest.php
npm run test:js
```

`HtmlAudit` memeriksa setiap halaman publik (beranda, 3 kategori, 4 halaman statis, 10 surat, 404): `lang`, `<title>`, viewport yang tidak melarang zoom, tepat satu `<h1>`, heading tidak melompat level, satu `<main>`, skip link menuju `#konten`, ID unik, rujukan ARIA (`aria-controls/labelledby/describedby`) menunjuk ID yang ada, label untuk setiap kontrol, tombol dan tautan bernama, gambar ber-alt, tanpa `tabindex` positif, beberapa `<nav>` berlabel. Bila tes ini gagal pada halaman nyata, itu temuan sungguhan; perbaiki templatnya, jangan melonggarkan lint.

### 1.4 Uji manual responsif (30 menit)

Gunakan DevTools mode perangkat dan satu ponsel sungguhan bila ada. Untuk **setiap** lebar 320, 360, 390, 768, 1024, dan 1280 px, buka halaman berikut dan centang:

| Halaman | Periksa |
|---|---|
| Beranda | Tidak ada scroll horizontal; hero dan kartu kategori tersusun satu kolom di sempit; banner cookie tidak menutup tombol penting (dapat ditutup) |
| Halaman surat | Pengalih Formulir/Pratinjau tampil di bawah 1024 px dan hilang di atasnya; di lebar tampil dua kolom dengan pratinjau lengket; kertas pratinjau tidak terpotong; tanggal dan pilihan nyaman di layar sentuh |
| Isi nama 90 huruf tanpa spasi | Pratinjau membungkus teks, tidak meluap (`overflow-wrap`) |
| Kategori, statis, 404 | Teks terbaca, tautan footer cukup besar |

Target sentuh minimal 44 px (PRD 10.7): kontrol berkelas `min-h-11`; tautan di dalam paragraf dikecualikan menurut WCAG 2.5.8.

### 1.5 Uji manual keyboard dan pembaca layar (20 menit)

**Keyboard saja** (cabut mouse): (1) Tab pertama harus menuju "Lewati ke konten"; (2) urutan Tab di halaman surat: header, formulir dari atas ke bawah, tombol, lalu pratinjau, Salin, Unduh PDF, FAQ, tautan terkait, footer, banner; (3) fokus selalu terlihat; (4) Enter di kolom teks tidak mengunduh; (5) di ponsel (atau lebar sempit), tombol "Formulir" dan "Pratinjau" dapat dipicu dengan Enter atau Spasi; (6) banner cookie dapat dioperasikan.

**Pembaca layar** (NVDA di Windows, VoiceOver di macOS atau iOS, TalkBack di Android), lima menit per perangkat: (1) judul halaman dan H1 diumumkan; (2) setiap kolom diumumkan dengan labelnya dan status "wajib"; (3) galat diumumkan saat muncul (`role="alert"`); (4) tombol pengalih diumumkan sebagai tombol dengan status ditekan; (5) hasil salin ("Tersalin") diumumkan lewat wilayah `aria-live`; (6) daftar FAQ dapat dibuka dan ditutup.

**Tambahan:** zoom teks hingga 200% dan lebar 320 px tanpa kehilangan fungsi (diuji juga di E2E); mode kontras tinggi OS; `prefers-reduced-motion` (situs tidak memakai animasi kustom).

### 1.6 Lighthouse aksesibilitas dan commit (5 menit)

```bash
npm run build && php artisan serve &
npx lhci autorun --collect.numberOfRuns=1 --collect.url=http://127.0.0.1:8000/surat-izin-sakit
vendor/bin/pint && git add -A
git commit -m "feat: perbaikan aksesibilitas, atribut form dari skema, dan lint HTML otomatis"
```

**Cek selesai S6-01**
- [ ] `HtmlAuditTest`, `AccessibilityLintTest`, dan `npm run test:js` lulus
- [ ] Tanpa scroll horizontal di 320 sampai 1280 px
- [ ] Alur keyboard dan satu pembaca layar lolos
- [ ] Skor Lighthouse Accessibility di atas 90

---

## 2. S6-02 Performa (1,5 jam)

### 2.1 Apa yang sudah baik dan apa yang ditambah (10 menit)

Sudah baik sejak awal: tanpa webfont (font sistem, jadi tidak ada permintaan dan tidak ada CLS dari font), tanpa gambar, Tailwind v4 dengan pembersihan otomatis, JavaScript situs hanya `consent.js` dan `actions.js` (axios dihapus di hari 5), Livewire dan Alpine dimuat hanya di halaman surat, indeks basis data sesuai ERD.

Ditambah hari ini:

| Lapisan | Isi | Syarat |
|---|---|---|
| Cache halaman penuh (`CachePublicPage`) | Beranda, kategori, empat halaman statis; header `X-Page-Cache: HIT/MISS` | `PAGE_CACHE=true`; hanya GET tanpa query, status 200, HTML, dan **tidak memuat** `name="_token"`, `wire:id=`, atau `data-csrf=` |
| Cache potongan (`PageCache::remember`) | Markdown panduan per surat dan waktu pembaruan, kategori di footer, sitemap | Mengikuti `PAGE_CACHE` |
| Versi cache | Perubahan model, seeder, atau `pages:flush` mengganti versi | Pembaruan massal `$query->update()` tidak memicu event: jalankan `pages:flush` |
| Anggaran query dan ukuran | `QueryBudgetTest`: beranda dan kategori maksimum 6 query, statis 3, halaman surat 16; tidak ada N+1 saat surat bertambah; HTML beranda di bawah 40 KB, halaman surat di bawah 90 KB | Tes |

Halaman surat **sengaja** tidak di-cache penuh (temuan 1). Biayanya sekitar sepuluh query ringan per kunjungan dan itu wajar.

### 2.2 Uji cache (25 menit)

```bash
# .env sementara
PAGE_CACHE=true
php artisan config:clear
curl -sI http://127.0.0.1:8000/ | grep -i x-page-cache     # MISS
curl -sI http://127.0.0.1:8000/ | grep -i x-page-cache     # HIT
curl -sI http://127.0.0.1:8000/surat-izin-sakit | grep -i x-page-cache   # (tidak ada: tidak pernah di-cache)
php artisan tinker --execute="App\Models\LetterType::first()->touch();"
curl -sI http://127.0.0.1:8000/ | grep -i x-page-cache     # MISS lagi (versi diganti)
php artisan pages:flush
```

Lalu:

```bash
vendor/bin/pest tests/Feature/PageCacheTest.php tests/Feature/QueryBudgetTest.php
```

Yang diuji: HIT/MISS, halaman surat tidak pernah masuk cache, query string dan 404 tidak di-cache, kunci berbeda per host, cache hanya bila diaktifkan, pembuangan lewat model dan perintah, cache sitemap, dan perilaku `PageCache::remember` (termasuk saat dimatikan).

**Peringatan Cloudflare (hari 7):** jangan memakai aturan "Cache Everything" untuk HTML. Halaman surat memuat token CSRF; aturan itu membagikannya ke semua orang. Biarkan HTML tidak di-cache di tepi (bawaan Cloudflare tidak men-cache HTML); cache aplikasi di atas sudah cukup. Pastikan `/livewire/*`, `/ads/*`, `/csp-report`, dan semua POST tidak pernah di-cache.

### 2.3 Aset dan server (20 menit)

- `npm run build` lalu catat ukuran berkas di `public/build/assets` (gzip). Anggaran yang disarankan: CSS di bawah 40 KB gzip; JavaScript situs di bawah 5 KB gzip; Livewire plus Alpine (hanya halaman surat) sekitar 60 sampai 80 KB gzip. Bila CSS jauh lebih besar, periksa `@source` di `app.css`.
- Aset ber-hash dilayani dengan `Cache-Control: public, immutable` dan kedaluwarsa satu tahun (lihat `docs/server/nginx.conf.contoh`).
- Di produksi jalankan `php artisan optimize` (cache konfigurasi, rute, tampilan, event) setiap deploy; opcache aktif dengan `validate_timestamps=0` dan muat ulang php-fpm saat deploy.
- Cache aplikasi: `CACHE_STORE=database` berfungsi; Redis (atau memcached) lebih cepat bila tersedia. Perubahan store tidak memengaruhi kode.
- Kompresi gzip untuk CSS, JS, JSON, XML; Brotli bila tersedia (di Cloudflare otomatis).

### 2.4 Ukur: Lighthouse dan waktu PDF (25 menit)

```bash
npm run build && php artisan optimize
npx lhci autorun         # memakai lighthouserc.json: 5 halaman, mobile 360 px, 3 kali
```

Target PRD: Performance, Accessibility, dan SEO mobile di atas 90; LCP di bawah 2,5 detik (peringatan), CLS di bawah 0,1 (galat), TBT di bawah 300 ms (peringatan). Catat skor di berkas `docs/lighthouse-hari6.md` untuk README hari 7. Lighthouse di mesin lokal tanpa throttling jaringan menyiratkan hasil lebih baik daripada produksi; ukur ulang pada URL produksi di hari 7.

Ukur waktu pembuatan PDF di mesin Anda dan di server hari 7:

```bash
php artisan tinker --execute='
$t=App\Models\LetterType::first(); $s=Database\Seeders\Letters\SuratIzinSakit::sample();
$l=app(App\Services\Letter\LetterRenderer::class)->renderFor($t,$s); $e=app(App\Services\Letter\PdfExporter::class);
$a=microtime(true); for($i=0;$i<10;$i++){ $e->render($l,$t->title);} echo round((microtime(true)-$a)/10*1000)." ms per PDF\n";
echo round(memory_get_peak_usage(true)/1048576,1)." MB puncak\n";'
```

Target: di bawah 1 detik dan di bawah 64 MB. Bila lebih lambat, periksa folder `storage/fonts` (cache font) dan opcache.

### 2.5 Commit

```bash
vendor/bin/pint && git add -A
git commit -m "perf: cache halaman publik dan potongan dengan versi, anggaran query, dan konfigurasi server"
```

**Cek selesai S6-02**
- [ ] `PageCacheTest` dan `QueryBudgetTest` lulus
- [ ] `X-Page-Cache` HIT pada halaman publik dan tidak ada pada halaman surat
- [ ] Lighthouse mobile: Performance, Accessibility, SEO di atas 90 (atau temuan dicatat)
- [ ] Waktu PDF tercatat

---

## 3. S6-03 Keamanan (0,5 jam)

### 3.1 Header dan CSP (10 menit)

| Header | Nilai | Catatan |
|---|---|---|
| `X-Content-Type-Options` | `nosniff` | |
| `X-Frame-Options` | `DENY` | Berpasangan dengan `frame-ancestors 'none'` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | |
| `Permissions-Policy` | kamera, mikrofon, geolokasi, pembayaran, USB, sensor dimatikan | |
| `Strict-Transport-Security` | `max-age` dari `HSTS_MAX_AGE`; tanpa `preload`; `includeSubDomains` hanya bila diminta | Hanya produksi dan HTTPS. **Mulai dengan `HSTS_MAX_AGE=300`** saat peluncuran pertama, naikkan bertahap (86400, lalu lebih lama) setelah HTTPS terbukti stabil, karena HSTS yang salah sulit dibatalkan |
| CSP | lihat di bawah | Mode `CSP_MODE`: `off`, `report-only`, `enforce` |

**Kebijakan CSP** (`CspPolicy`): `default-src 'self'`; `script-src 'self'` (tanpa `'unsafe-inline'`, tanpa wildcard; tes menjaganya); `style-src 'self' 'unsafe-inline'` (Livewire menyisipkan `<style>`, Alpine memakai atribut gaya); `img-src 'self' data:`; `font-src 'self'`; `connect-src 'self'`; `frame-src 'none'`; `object-src 'none'`; `base-uri 'self'`; `form-action 'self'`; `frame-ancestors 'none'`; `upgrade-insecure-requests` pada HTTPS; `report-uri /csp-report`.

Tambahan bersyarat: halaman surat mendapat `'unsafe-eval'` pada `script-src` (Alpine standar; dihapus bila `livewire.csp_safe` aktif); `GA4_ID` menambahkan domain Google Tag sesuai dokumentasi resmi Google; `ADSENSE_CLIENT` membuat kebijakan **tidak dapat di-enforce** (tetap Report-Only) sesuai temuan 3.

**Rencana penerapan CSP:**
1. Hari 6: `CSP_MODE=off` lokal, uji manual dengan `report-only`.
2. Hari 7: produksi `report-only`; pantau log (`csp.violation`) beberapa hari.
3. Setelah bersih: `CSP_MODE=enforce` untuk halaman tanpa AdSense.
4. Sprint 2: pindahkan logika Alpine ke `Alpine.data` dan aktifkan `csp_safe` (hapus `'unsafe-eval'`); rancang CSP berbasis nonce sebelum mengaktifkan AdSense.

**Uji manual (10 menit):**

```bash
# .env sementara
CSP_MODE=report-only
php artisan config:clear && composer run dev
curl -sI http://127.0.0.1:8000/ | grep -i content-security
```

Buka `/surat-izin-sakit` dengan DevTools Console: isi formulir, ganti tab, salin, unduh PDF. **Tidak boleh ada pesan "Content Security Policy"** (pesan akan berlabel Report Only). Bila ada, catat sumbernya: itu titik yang harus diperbaiki sebelum `enforce`. Uji juga `/` dan `/tentang`. Catatan: dengan `npm run dev` Vite memakai server `localhost:5173` yang pasti melanggar CSP; uji CSP dengan `npm run build`.

### 3.2 Laporan, pembatas laju, dan proxy (5 menit)

- `POST /csp-report`: menerima format `report-uri` dan Reporting API; mencatat hanya bidang berguna dengan query string dibuang dan nilai dipotong (300 karakter, karakter kontrol dibuang); batas 16 KB dan 30 per menit. Dikecualikan dari CSRF (di `bootstrap/app.php`).
- `POST /livewire/update`: `throttle:livewire` (300 per menit dan 6000 per jam per IP). Lihat catatan di `AppServiceProvider`: bila `Livewire::setUpdateRoute` berbeda di versi Anda, rujuk dokumentasi "update endpoint" Livewire dan pertahankan middleware `web` dan `throttle`.
- Batas ukuran muatan Livewire: buka `config/livewire.php` (`php artisan livewire:publish --config`) dan periksa kunci muatan (mis. ukuran maksimum, kedalaman, jumlah panggilan); setel ukuran maksimum sekitar 256 KB bila kuncinya ada di versi Anda. Selain itu, `client_max_body_size 256k` di Nginx dan `post_max_size=512K` di PHP.
- **IP pengunjung sebenarnya.** Pembatas laju dan kelayakan iklan bergantung pada `$request->ip()`. Dua pilihan: (A, disarankan) Nginx dengan `real_ip` dan rentang IP Cloudflare sehingga `REMOTE_ADDR` sudah benar, lihat `nginx.conf.contoh`; atau (B) `trustProxies(at: '*')` hanya bila server asal tidak dapat dijangkau langsung dari internet. Tanpa salah satunya, semua pengunjung tampak berasal dari satu IP (satu pembatas untuk semua orang) atau skema selalu `http`.

### 3.3 Tinjauan CSRF, sanitasi, dan rahasia (5 menit)

| Risiko | Pengaman | Diuji di |
|---|---|---|
| CSRF pada unduhan PDF dan Livewire | Token di form dan Livewire; 419 ramah | `LetterPdfTest` (hari 4), E2E |
| XSS lewat isian | Blade `{{ }}` meng-escape; PDF meng-escape; `nl2br(e())` | `LetterDocumentComponentTest`, `PdfTemplateTest`, E2E "isian berisi HTML" |
| XSS lewat konten panduan atau FAQ | Markdown: HTML mentah dibuang, `javascript:` ditolak; JSON-LD di-hex | `ContentSeedTest`, `SeoMetaTest` |
| Injeksi template | Template diurai menjadi pohon; nilai pengguna tidak pernah diurai ulang | `LetterRendererTest` |
| SSRF lewat PDF | `isRemoteEnabled=false`, `isPhpEnabled=false` | `PdfExporter` |
| Penyalahgunaan | Pembatas laju (PDF, Livewire, laporan CSP, kelayakan iklan) | `LetterPdfTest`, `CspReportTest` |
| Kebocoran konfigurasi | `APP_DEBUG=false`, berkas `.env` dilarang di Nginx; `.env.production.example` | Daftar periksa hari 7 |
| Rantai pasokan | `composer audit` dan `npm audit --omit=dev --audit-level=high` di CI | CI |

### 3.4 Tes dan commit (10 menit)

```bash
vendor/bin/pest tests/Unit/CspPolicyTest.php tests/Feature/SecurityHeadersTest.php tests/Feature/CspReportTest.php
composer audit && npm audit --omit=dev --audit-level=high
vendor/bin/pint && git add -A
git commit -m "feat: header keamanan, CSP Report-Only, laporan CSP, dan pembatas laju Livewire"
```

**Cek selesai S6-03**
- [ ] Header keamanan ada di semua respons; HSTS hanya produksi dan HTTPS
- [ ] Alur surat berjalan tanpa pesan CSP di Console (mode report-only)
- [ ] `composer audit` dan `npm audit` bersih (atau temuan dicatat dengan alasan)
- [ ] Anda tahu bagaimana IP pengunjung sampai ke aplikasi di produksi

---

## 4. S6-04 Tes fitur setiap halaman surat dan E2E (1,5 jam)

### 4.1 Peta cakupan (10 menit)

| Lapisan | Cakupan | Berkas |
|---|---|---|
| Unit (murni, cepat) | Renderer, parser, builder skema, CSP, sitemap, JSON-LD, konten, definisi 10 surat, HtmlAudit | `tests/Unit` |
| Fitur (HTTP) | **Setiap halaman surat** terbuka, berjudul unik, lolos lint aksesibilitas, menghasilkan PDF valid, aman, berkonten; halaman publik; header; cache; anggaran query | `LetterCatalogTest`, `LetterPdfTest`, `AccessibilityLintTest`, `SeoMetaTest`, `ContentSeedTest`, dll. |
| JavaScript | Logika persetujuan cookie, aksi tombol, kontras tema | `tests/js` |
| E2E (browser) | Alur beranda sampai unduh PDF di tiga profil, validasi, responsif 320 sampai 1280 px, target sentuh, axe, keyboard, banner cookie, header, galat konsol dan CSP | `tests/e2e` |
| Lighthouse | Skor Performance, Accessibility, SEO, CLS, LCP | `lighthouserc.json` |

PRD 13 meminta tes fitur "setiap halaman surat terbuka dan menghasilkan PDF valid untuk data contoh" dan E2E alur utama di mobile dan desktop; kedua syarat itu terpenuhi oleh tabel di atas.

### 4.2 Jalankan tes fitur (20 menit)

```bash
composer test            # seluruh suite PHP
vendor/bin/pest tests/Feature --parallel      # lebih cepat bila ekstensi pcntl tersedia
```

Perhatikan kegagalan **pertama** dari tiap berkas; sering satu akar masalah memicu banyak kegagalan (mis. berkas Blade belum tersalin).

### 4.3 Jalankan E2E (40 menit)

```bash
php artisan migrate:fresh --seed
npm run build
npx playwright test --project=desktop            # mulai dari desktop
npx playwright test                              # tiga profil
npx playwright show-report                       # laporan dan tangkapan layar kegagalan
npx playwright test --ui                         # mode interaktif untuk debugging
```

Isi spesifikasi:

| Berkas | Yang diuji |
|---|---|
| `alur-utama` | Beranda, kategori, surat; isi formulir; pratinjau; salin (isi papan klip diperiksa di Chromium); unduh PDF (nama berkas dan awalan `%PDF-`); isian tidak hilang; waktu di bawah 90 detik; tanpa galat JavaScript; HTML di isian tampil sebagai teks; validasi kosong, tanggal terbalik, NIK; 404 noindex; tautan footer |
| `responsif` | Tanpa scroll horizontal di 6 lebar untuk 16 halaman publik; data panjang tanpa spasi; target sentuh 44 px; pengalih Formulir/Pratinjau |
| `aksesibilitas` | axe WCAG 2.1 AA di semua halaman publik, 404, kondisi galat validasi, dan dengan banner cookie; keyboard (skip link, isi tanpa mouse, fokus terlihat, Enter tidak mengunduh, banner); zoom 200% |
| `cookie-dan-keamanan` | Banner dan penyimpanan pilihan; pilihan kedaluwarsa atau rusak; **tidak ada permintaan ke pihak ketiga**; header keamanan; robots dan sitemap; tanpa galat konsol atau pelanggaran CSP; JSON-LD valid |

**Tentang hasil pertama:** spesifikasi ini belum pernah dijalankan oleh siapa pun. Wajar bila beberapa tes gagal pada percobaan pertama karena selektor, label, atau waktu. Bedakan tiga jenis kegagalan: (1) bug aplikasi (perbaiki aplikasinya); (2) tes keliru (mis. label yang berbeda; perbaiki tesnya dengan alasan); (3) tes tidak stabil (tambahkan `expect` yang menunggu, bukan `waitForTimeout`). Pelanggaran axe pada warna atau target sentuh adalah temuan nyata, bukan kesalahan tes.

### 4.4 CI (10 menit)

`ci.yml` kini menjalankan `composer audit`, `npm audit`, dan `npm run test:js` di samping Pint, Larastan, dan Pest. `e2e.yml` terpisah (dipicu manual atau saat PR mengubah kode aplikasi) menjalankan Playwright dengan basis data SQLite yang di-seed dan mengunggah laporan bila gagal. Mulailah dengan menjalankannya manual (`workflow_dispatch`) sampai stabil.

### 4.5 Commit (10 menit)

```bash
vendor/bin/pint && git add -A
git commit -m "test: tes fitur lengkap, spesifikasi E2E Playwright, dan konfigurasi Lighthouse"
```

**Cek selesai S6-04**
- [ ] `composer test` hijau
- [ ] E2E desktop hijau; ponsel 360 dan ponsel hijau atau temuan tercatat
- [ ] Setiap kegagalan sudah diklasifikasikan (bug, tes keliru, tidak stabil)

---

## 5. S6-05 Perbaikan bug dan perapian (0,75 jam)

### 5.1 Triase temuan (20 menit)

Kumpulkan semua temuan dari hari ini dan hari-hari sebelumnya ke satu daftar (tabel di `docs/temuan-sprint-1.md`): gejala, penyebab, tingkat (menghalangi peluncuran / sebaiknya diperbaiki / dicatat untuk Sprint 2), status. Urutan perbaikan: (1) apa pun yang merusak alur utama atau keamanan; (2) aksesibilitas yang gagal axe; (3) anggaran performa; (4) kosmetik.

**Titik berisiko tertinggi** (kode yang belum pernah dijalankan di browser sepanjang sprint; periksa lebih dulu bila ada yang aneh):

| Area | Mengapa berisiko | Gejala yang mungkin |
|---|---|---|
| Ekspresi Alpine di templat Livewire (`tab`, salin, `$wire.showMissing()`, `$root.scrollIntoView`) | Ditulis tanpa dijalankan | Pengalih tidak berpindah, Salin tidak berfungsi, galat konsol |
| `Livewire::setUpdateRoute` dan `throttle:livewire` | API bergantung versi | Formulir berhenti memperbarui, 404 atau 405 pada `/livewire/update` |
| Pemulihan `old('data')` saat mount | Bergantung urutan sesi dan Livewire | Isian tidak pulih setelah penolakan server |
| `@use` dan atribut dinamis di komponen Blade | Perilaku Blade | Galat kompilasi tampilan |
| Binding `{letterType}` bersama Livewire dan POST PDF | Interaksi rute | 404 yang tidak terduga |
| DomPDF lewat `barryvdh/laravel-dompdf` | Hanya Dompdf langsung yang diuji di sandbox | Font, margin, atau halaman berbeda dari `docs/contoh-hasil` |
| Cookie banner dan `consent.js` di browser nyata | Bagian DOM tidak diuji otomatis | Banner tidak muncul atau tidak tertutup |
| CSP dan `unsafe-eval` | Perilaku peramban | Pesan konsol CSP; alat berhenti bekerja saat `enforce` |

### 5.2 Perbaiki dengan disiplin (20 menit)

Satu temuan, satu commit, dengan tes yang gagal dulu bila memungkinkan. Jangan mengubah tes agar lolos tanpa memahami penyebabnya. Pesan commit mengikuti pola `fix: ...` dan menyebut gejalanya.

### 5.3 Perapian dan penutup (15 menit)

```bash
composer check && npm run test:js && npx playwright test --project=desktop
git push
```

- [ ] Semua tes hijau, CI hijau
- [ ] Skor Lighthouse dan waktu PDF dicatat
- [ ] Daftar temuan sprint tersusun; yang "menghalangi peluncuran" sudah nol
- [ ] Catat realisasi jam per tugas (retrospektif hari 7)
- [ ] Definition of Done: berfungsi di 360 px dan desktop; Pint, Larastan, tes lulus; tidak ada isian tersimpan; teks baku

---

## Bila waktu mepet

Cadangan hari ini hanya 0,75 jam pada S6-05. Urutan pemangkasan (selaras Rencana Sprint bagian 7: "lewati tes E2E; pertahankan tes unit dan fitur utama"):

1. Lewati menjalankan E2E di tiga profil; cukup `desktop` dan `ponsel-360` untuk `alur-utama` dan `aksesibilitas`.
2. Lewati pembaca layar pada perangkat kedua dan ketiga; satu perangkat cukup.
3. Tunda `QueryBudgetTest` ke hari 7 bila angka batasnya perlu penyesuaian.

**Jangan dipangkas:** header keamanan dan pembatas laju, lint aksesibilitas, tes kontras, uji manual keyboard di halaman surat, dan tes PDF untuk setiap surat.

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| Semua halaman error `Target class [App\Services\Performance\PageCache] ...` atau konstruktor | `Illuminate\Contracts\Cache\Repository` belum terikat; jalankan `php artisan optimize:clear`; pastikan `config/cache.php` ada |
| `Call to undefined method Livewire\Livewire::setUpdateRoute()` | Versi Livewire berbeda; hapus pemanggilan itu dari `AppServiceProvider` dan kerjakan pembatasan lewat Nginx (`limit_req`) sampai API dikonfirmasi |
| Formulir tidak memperbarui setelah menambah pembatas | Rute pembaruan Livewire tidak terdaftar benar; periksa `php artisan route:list | grep livewire` dan konsol browser |
| `419 Page Expired` saat unduh di produksi | Cookie sesi tidak terkirim (`SESSION_SECURE_COOKIE=true` tanpa HTTPS, atau domain berbeda); periksa `APP_URL` dan trusted proxies |
| Pembatas laju membatasi semua orang sekaligus | `$request->ip()` selalu IP proxy; atur `real_ip` di Nginx atau `trustProxies` |
| Banner CSP penuh pelanggaran `script-src-elem` dari `localhost:5173` | Memakai `npm run dev`; uji CSP dengan `npm run build` |
| Pelanggaran CSP `eval` pada halaman surat | Atribut `csp.livewire` tidak terkirim; pastikan `LetterTypeController` versi baru dipakai |
| Halaman beranda tidak berubah setelah mengedit konten | Cache aktif; `php artisan pages:flush` (pembaruan massal tidak memicu event) |
| `X-Page-Cache` tidak pernah muncul | `PAGE_CACHE` bernilai `false`, atau halaman memuat token (itu benar untuk halaman surat) |
| `AccessibilityLintTest` gagal "Kontrol formulir tanpa label" | Komponen `letter-field` versi lama; salin versi baru |
| `aria-labelledby="judul-formulir"` menunjuk ID yang tidak ada | `form.blade.php` atau `preview.blade.php` versi lama (tanpa `id` pada `<h2>`) |
| `npm run test:js` gagal pada tes kontras: token tidak ditemukan | Format variabel tema di `app.css` berubah; tes membaca `--color-<nama>: #rrggbb;` |
| Playwright: `Executable doesn't exist` | `npx playwright install --with-deps chromium` belum dijalankan |
| Playwright: selektor label ganda | Gunakan `exact: true` atau selektor yang lebih spesifik; label "Nama lengkap" muncul sekali per surat |
| E2E gagal hanya di ponsel 360 | Seringnya panel pratinjau tersembunyi; panggil `openPreview(page)` sebelum memeriksa pratinjau |
| axe melaporkan `color-contrast` pada komponen daisyUI | Temuan nyata; sesuaikan token warna di `app.css` dan jalankan `npm run test:js` untuk menjaga rasio |
| Lighthouse Performance rendah di lokal | `php artisan serve` tanpa opcache dan tanpa kompresi; ukur di server dengan Nginx, opcache, dan gzip |

## Catatan untuk hari 7 dan Sprint 2

- **Hari 7 (rilis):** (1) server: Nginx dari `docs/server/nginx.conf.contoh`, PHP-FPM dengan opcache, `.env` dari `.env.production.example`, `php artisan optimize`, deploy otomatis lewat GitHub Actions; (2) Cloudflare: SSL Full (strict), jangan men-cache HTML, atur Page Rule agar `/livewire/*`, `/ads/*`, `/csp-report`, dan POST tidak di-cache, dan pastikan "IP Geolocation" aktif bila ingin header `CF-IPCountry`; (3) `CSP_MODE=report-only` dan `HSTS_MAX_AGE=300` pada peluncuran pertama; (4) atur rotasi log 30 hari (`LOG_DAILY_DAYS`) sesuai Kebijakan Privasi dan konfigurasi pelacak galat agar tidak merekam isi `data`; (5) kirim sitemap ke Search Console dan jalankan Rich Results Test (S7-02); (6) ukur ulang Lighthouse dan Core Web Vitals di URL produksi untuk README dan sprint review.
- **Sprint 2:** `csp_safe` dan `Alpine.data` untuk menghapus `'unsafe-eval'`; CSP berbasis nonce dan `strict-dynamic` sebelum AdSense diaktifkan; CMP bersertifikat bila ingin iklan ke EEA, Inggris, dan Swiss; Redis untuk cache; stabilkan E2E di CI sebagai gerbang PR.
