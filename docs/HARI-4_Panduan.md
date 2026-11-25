# Panduan Hari 4: PDF dan 10 Surat (6 jam)

Sprint 1 SuratKilat, MVP Rilis 1. Acuan: Rencana Sprint bagian 4 dan 5, PRD 6.2 (FR-05), 6.3 (aturan format surat), 6.5 (UC-06), 7 (katalog 10 surat), 12 (keamanan), 13 (pengujian), 15 (risiko format surat).

**Prasyarat:** Hari 1 sampai 3 selesai (CI hijau; formulir, pratinjau, dan tombol Salin berfungsi untuk surat izin sakit).

**Hasil akhir hari ini:** tombol Unduh PDF bekerja; 10 jenis surat ter-seed dan masing-masing menghasilkan PDF A4 yang rapi dari data contoh.

## Cara kerja (baca dulu, 10 menit)

```
Formulir (<form id="letter-form" method=POST>, kontrol ber-name="data[key]")
   │  klik "Unduh PDF" (aktif bila isian lengkap)
   ▼
POST /{letterType}/pdf ── throttle: 10/menit dan 60/jam per IP ── 429 → halaman ramah
   │  Route::bind: hanya surat terbit (selain itu 404)
   ▼
LetterPdfController
   1. Validator ← FieldSchemaBuilder::rules()   ── gagal → redirect + old('data') + galat
   2. LetterRenderer::renderFor()               ── RenderedLetter (sama dengan pratinjau)
   3. PdfExporter::render()                     ── pdf/letter.blade.php → DomPDF → string biner
   4. response(attachment, no-store)            ── gagal → report() + pesan umum + isian dipulihkan
```

Keputusan penting (rinci di `docs/adr/0004-ekspor-pdf-dompdf.md`):

1. **Form POST biasa, bukan aksi Livewire.** Validasi ulang, pembatasan laju, dan binding surat terbit ada di rute, sesuai PRD 10.5 dan UC-06. Atribut `name="data[key]"` membuat browser mengirim nilai terkini walau debounce Livewire belum sempat menyinkronkan ketikan terakhir.
2. **Font inti "Times" (setara Times New Roman), cadangan "DejaVu Serif".** Font inti ringan tetapi hanya memuat karakter Windows-1252 (cukup untuk bahasa Indonesia). Bila isian memuat huruf lain (Yunani, Arab), `PdfFontSelector` beralih otomatis agar tidak muncul tanda tanya.
3. **Tanda tangan tidak pernah sendirian di halaman baru.** Paragraf terakhir ditahan sepaket dengan blok tanda tangan (`page-break-inside: avoid`). Ini ditemukan saat pengujian: tanpa itu, surat yang melewati satu halaman sedikit saja menaruh tanda tangan sendirian di halaman 2.
4. **Renderer diperluas** agar surat kuasa, pernyataan, dan keterangan domisili bisa dibuat (langkah A).

## Ringkasan jadwal

Total 6 jam. S4-03 dipecah karena perluasan renderer harus ada sebelum template PDF dan surat baru.

| Urutan | Tugas | Jam | Hasil |
|---|---|---|---|
| A | S4-03a Perluasan renderer | 0,5 | Judul, tanggal di bawah, dua penanda tangan, daftar Label: nilai |
| B | S4-01 Template PDF A4 | 1,5 | PDF surat izin sakit rapi dengan font dan margin baku |
| C | S4-02 Endpoint unduhan | 1,25 | POST /{surat}/pdf: validasi ulang, rate limit, tes |
| D | S4-03b Sembilan surat lain | 2,5 | 10 surat ter-seed, ditinjau tata bahasanya |
| E | S4-04 Cadangan dan penutup | 0,25 | `composer check` hijau, CI hijau |

S4-03 total = 0,5 + 2,5 = 3 jam sesuai rencana.

## Isi paket file

Berkas bertanda (menimpa) menggantikan versi hari sebelumnya.

```
# Layanan
app/Services/Letter/RenderedLetter.php               (menimpa, hari 2)
app/Services/Letter/LetterRenderer.php               (menimpa, hari 2)
app/Services/Letter/PdfFontSelector.php
app/Services/Letter/PdfExporter.php
# HTTP
app/Http/Controllers/LetterPdfController.php
routes/web.php                                       (menimpa, hari 3)
app/Providers/AppServiceProvider.php                 (menimpa, hari 3; tambah rate limiter)
app/Livewire/LetterGenerator.php                     (menimpa, hari 3; pulihkan old('data'))
# Tampilan
resources/views/pdf/letter.blade.php
resources/views/components/letter-document.blade.php (menimpa, hari 2)
resources/views/components/letter-field.blade.php    (menimpa, hari 3; atribut name)
resources/views/livewire/letter-generator/form.blade.php     (menimpa, hari 3)
resources/views/livewire/letter-generator/actions.blade.php  (menimpa, hari 3)
resources/views/letters/show.blade.php               (menimpa, hari 3)
resources/views/errors/{429,419}.blade.php
# Data surat
database/seeders/Letters/Fields.php
database/seeders/Letters/Surat{IzinSekolah,IzinKerja,LamaranKerja,PengunduranDiri,Kuasa,
                              Pernyataan,KeteranganDomisili,PermohonanCuti,PengajuanMagang}.php
database/seeders/LetterTypeSeeder.php                (menimpa, hari 2; daftar 10 surat)
# Tes
tests/Pest.php                                       (menimpa, hari 1; tambah withoutVite)
tests/Unit/{PdfFontSelector,LetterRendererLayout,LetterDefinitions}Test.php
tests/Feature/{LetterPdf,PdfTemplate,LetterCatalog,HomeCatalogCount}Test.php  (HomeCatalogCount menimpa hari 2)
# Dokumen
docs/adr/0004-ekspor-pdf-dompdf.md
docs/contoh-hasil/*.pdf                              (10 PDF acuan tampilan yang diharapkan)
```

**Status pengujian paket ini (jujur):**

- **Sudah dijalankan di sandbox (PHP 8.3):** 132 kasus tes unit lulus, termasuk 62 kasus lama dari hari 2. Itu mencakup renderer yang diperluas, pemilih font, dan seluruh 10 definisi surat (skema valid, tidak ada kunci template yang hilang, data contoh sesuai aturan, tidak ada spasi atau tanda baca rusak saat hanya field wajib terisi, pratinjau kosong menampilkan penanda label).
- **Template PDF dirender sungguhan dengan Dompdf 3.1.6** di sandbox untuk ke-10 surat: semuanya satu halaman A4, teks Indonesia benar, tanda tangan tertahan bersama paragraf terakhir, dan karakter non-Latin beralih ke DejaVu Serif. Hasilnya ada di `docs/contoh-hasil/`. Pengecualian: sandbox memakai Dompdf langsung dan pengompilasi Blade mini untuk subset sintaks template, bukan pembungkus `barryvdh/laravel-dompdf` dan mesin Blade Laravel.
- **Belum pernah dijalankan:** controller, rate limiter, komponen Livewire, dan semua tes Feature (butuh proyek Laravel utuh). Perlakukan itu sebagai kode yang sudah ditinjau tetapi belum dieksekusi, dan jalankan `composer check` di langkah E.
- `barryvdh/laravel-dompdf` v3.1.2 dikonfirmasi lewat pencarian mendukung Laravel 13.

---

## Persiapan (10 menit)

```bash
git checkout -b hari-4                      # opsional
composer require barryvdh/laravel-dompdf
composer require --dev smalot/pdfparser     # opsional: tes isi PDF; tes itu otomatis dilewati bila tidak ada
mkdir -p storage/fonts
composer show barryvdh/laravel-dompdf | grep versions   # harus 3.1.2 atau lebih baru untuk Laravel 13
php -m | grep -E "dom|mbstring"             # keduanya wajib; ekstensi gd tidak diperlukan
```

Folder `storage/fonts` dipakai DomPDF untuk cache metrik font; pastikan bisa ditulis oleh pengguna web server (penting di server hari 7).

Opsional: `php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"` bila ingin melihat `config/dompdf.php`. Paket ini tidak mengubah konfigurasi itu: opsi keamanan diatur di `PdfExporter`.

---

## A. S4-03a Perluasan renderer (0,5 jam)

Tiga surat MVP tidak bisa dibuat dengan renderer hari 2 karena butuh: judul di tengah (SURAT KUASA), tanggal di atas tanda tangan, dua penanda tangan (Pemberi dan Penerima Kuasa; Ketua RT dan "Mengetahui" Ketua RW), dan blok identitas rata (Nama: ..., NIK: ...).

### A.1 Salin berkas (5 menit)

```bash
cp app/Services/Letter/RenderedLetter.php app/Services/Letter/LetterRenderer.php  <proyek>/app/Services/Letter/
cp resources/views/components/letter-document.blade.php  <proyek>/resources/views/components/
cp tests/Unit/LetterRendererLayoutTest.php  <proyek>/tests/Unit/
```

### A.2 Yang bertambah (15 menit)

| Opsi `format_options` atau sintaks | Fungsi |
|---|---|
| `title` | Judul di tengah, tebal, bergaris bawah. Bila ada `nomor`, nomor tampil di bawah judul |
| `date_position: "bottom"` | Tempat-tanggal tampil di atas tanda tangan (kuasa, pernyataan, keterangan), bukan di kanan atas |
| `cosigner_closing`, `cosigner_name` | Penanda tangan kedua di kiri; hilang otomatis bila keduanya kosong |
| `closing` kini berupa template | Mis. `Ketua RT {{ rt }} RW {{ rw }},` |
| `salutation: ""` | Tanpa salam pembuka |
| `\` di akhir baris template | Memaksa baris baru. Tanpa ini, baris tunggal tetap menjadi lanjutan kalimat |
| Paragraf `Label: nilai` | Dikenali otomatis (minimal dua baris, semuanya berbentuk Label: nilai, label huruf saja maks. 30 karakter). Tampil sebagai tabel rata di pratinjau dan PDF, dan sebagai teks berjajar pada hasil salin |

Contoh blok identitas dengan baris opsional (perhatikan `\` diletakkan **di dalam** blok kondisi, sehingga baris itu hilang utuh bila kosong):

```
Nama: {{ nama }}\
Jabatan: {{ jabatan }}{{#if divisi}}\
Divisi: {{ divisi }}{{/if}}
```

Semua perubahan kompatibel mundur: surat izin sakit tidak berubah dan tes hari 2 tetap lulus.

### A.3 Tes dan commit (10 menit)

```bash
vendor/bin/pest tests/Unit
vendor/bin/pest tests/Feature/LetterDocumentComponentTest.php
vendor/bin/pint && git add -A
git commit -m "feat: renderer mendukung judul, tanggal di bawah, dua penanda tangan, dan daftar Label: nilai"
```

**Cek selesai A**
- [ ] Tes unit hari 2 dan tes baru lulus
- [ ] Anda paham aturan `\` dan mengapa letaknya di dalam blok `{{#if}}`

---

## B. S4-01 Template PDF A4 (1,5 jam)

### B.1 Salin berkas (5 menit)

```bash
cp app/Services/Letter/PdfFontSelector.php app/Services/Letter/PdfExporter.php  <proyek>/app/Services/Letter/
mkdir -p <proyek>/resources/views/pdf && cp resources/views/pdf/letter.blade.php <proyek>/resources/views/pdf/
cp tests/Unit/PdfFontSelectorTest.php  <proyek>/tests/Unit/
cp tests/Feature/PdfTemplateTest.php   <proyek>/tests/Feature/
cp tests/Pest.php                      <proyek>/tests/Pest.php
```

`tests/Pest.php` yang baru menambahkan `withoutVite()` pada semua tes Feature, sehingga tes tidak lagi bergantung pada aset yang sudah dibangun (`npm run build`).

### B.2 Pahami template (25 menit)

| Aspek | Pilihan | Alasan |
|---|---|---|
| Kertas dan margin | A4; atas, kanan, bawah 2,5 cm; kiri 3 cm | Margin surat resmi (kiri lebih lebar untuk jilid) |
| Font | `Times` 12 pt, jarak baris 1,45; DejaVu Serif bila ada karakter non-Windows-1252 | FR-05: Times New Roman atau serupa |
| Isi | Paragraf rata kiri-kanan; blok identitas berupa tabel dengan kolom label 4,9 cm | Rapi dan konsisten |
| Tanda tangan | Tabel dua kolom 50%; kolom kiri (penanda tangan kedua) kosong bila tidak ada; ruang tanda tangan 2,3 cm | Format yang lazim; tabel karena DomPDF tidak mendukung flex/grid |
| Tanggal | Kanan atas, atau di atas tanda tangan bila `dateAtBottom` | Mengikuti jenis surat |
| Penahan halaman | Paragraf terakhir dan tanda tangan dalam satu `div.keep` | Tanda tangan tidak sendirian di halaman baru |
| Keamanan | Semua isian lewat `{{ }}` (escape); `nl2br(e(...))` untuk baris baru; remote dan PHP dimatikan di `PdfExporter` | PRD 12 |
| Judul PDF | `<title>` berisi judul jenis surat, bukan isian pengguna | Metadata tidak membocorkan data |

Penanda `[Label]` tidak pernah masuk PDF: PDF selalu dirender dengan `preview: false` setelah validasi lengkap.

### B.3 Coba menghasilkan PDF (30 menit)

```bash
php artisan migrate:fresh --seed
php artisan tinker
```

```php
>>> $t = App\Models\LetterType::first();
>>> $s = Database\Seeders\Letters\SuratIzinSakit::sample();
>>> $letter = app(App\Services\Letter\LetterRenderer::class)->renderFor($t, $s);
>>> file_put_contents(storage_path('app/uji.pdf'), app(App\Services\Letter\PdfExporter::class)->render($letter, $t->title));
```

Buka `storage/app/uji.pdf` lalu bandingkan dengan `docs/contoh-hasil/surat-izin-sakit.pdf`. Periksa:

- [ ] Satu halaman A4; margin kiri tampak lebih lebar daripada kanan
- [ ] Tanggal rata kanan, "Hal : Izin sakit" sejajar titik dua-nya
- [ ] Paragraf rata kiri-kanan; huruf serif (Times)
- [ ] Ruang tanda tangan cukup, nama bergaris bawah
- [ ] Buka juga di HP dan Adobe Reader/pratinjau macOS (tampilan harus sama)
- [ ] Cetak ke printer atau "Cetak ke PDF" skala 100%: tidak terpotong

Hapus berkas uji setelah selesai (isinya hanya data contoh, tetapi jangan biarkan ada PDF di folder aplikasi).

Eksperimen yang disarankan: ubah nama sample menjadi `Ωmega Ñandú` dan render ulang: PDF harus memakai DejaVu Serif tanpa tanda tanya; kembalikan setelahnya.

### B.4 Tes dan commit (20 menit)

```bash
vendor/bin/pest tests/Unit/PdfFontSelectorTest.php tests/Feature/PdfTemplateTest.php
vendor/bin/pint && git add -A
git commit -m "feat: template PDF A4 dengan DomPDF, pemilih font, dan penahan tanda tangan"
```

`PdfTemplateTest` memeriksa margin dan font, escape isian (`<script>`, `<img>`), tabel blok identitas, judul, nomor, dua penanda tangan, dan penahan halaman.

**Cek selesai B**
- [ ] PDF izin sakit rapi di Chrome, HP, dan hasil cetak
- [ ] Karakter non-Latin tidak menjadi tanda tanya

---

## C. S4-02 Endpoint unduhan PDF (1,25 jam)

### C.1 Salin berkas (10 menit)

```bash
cp app/Http/Controllers/LetterPdfController.php  <proyek>/app/Http/Controllers/
cp routes/web.php                                <proyek>/routes/web.php
cp app/Providers/AppServiceProvider.php          <proyek>/app/Providers/
cp app/Livewire/LetterGenerator.php              <proyek>/app/Livewire/
cp resources/views/components/letter-field.blade.php <proyek>/resources/views/components/
cp resources/views/livewire/letter-generator/{form,actions}.blade.php <proyek>/resources/views/livewire/letter-generator/
cp resources/views/letters/show.blade.php        <proyek>/resources/views/letters/
cp resources/views/errors/{429,419}.blade.php    <proyek>/resources/views/errors/   # buat folder errors bila belum ada
cp tests/Feature/LetterPdfTest.php               <proyek>/tests/Feature/
```

### C.2 Pahami (30 menit)

| Bagian | Yang perlu dipahami |
|---|---|
| `Route::post('/{letterType}/pdf')` + `throttle:letter-pdf` | Pembatas laju berjalan sebelum binding, jadi slug asing pun terhitung. 10 per menit dan 60 per jam per IP |
| Validasi ulang | `Validator::make($request->all(), rules('data'))`; hanya kunci yang ada di skema dilanjutkan (`validated()`), kunci lain dibuang |
| Gagal validasi | Redirect ke halaman surat dengan `withErrors` dan `withInput(data)`. Komponen membaca `old('data')` di `mount()`, mengisi ulang, lalu memanggil `showMissing()` agar semua galat tampil (UC-06 alur alternatif) |
| PDF gagal dibuat | `report($e)`, isian dipulihkan, alert umum dari `session('pdf_error')` |
| Header respons | `attachment; filename="<slug>.pdf"`, `Cache-Control: no-store, private`, `nosniff`. Nama berkas tidak memuat data pengguna |
| Tombol Unduh | Bila `isComplete`: `type=submit form="letter-form"`. Bila belum: klik menampilkan galat dan kembali ke tab Formulir. Server tetap memvalidasi, jadi status tombol hanya kemudahan |
| Enter di kolom teks | Dicegah agar tidak memicu unduhan tanpa sengaja (textarea tetap boleh Enter) |
| Halaman 429 dan 419 | Pesan ramah berbahasa Indonesia (UC-06: "tampil pesan untuk mencoba lagi beberapa saat"; 419 = sesi kedaluwarsa) |

### C.3 Uji manual (25 menit)

```bash
composer run dev
```

Buka `/surat-izin-sakit`:

1. Biarkan kosong, klik "Unduh PDF": galat wajib muncul di semua kolom wajib; di mobile tab pindah ke Formulir.
2. Isi kota, "Ditujukan kepada", dan nama, lalu langsung klik "Unduh PDF" tanpa menunggu: file `surat-izin-sakit.pdf` terunduh dan berisi ketikan terakhir (bukti atribut `name` bekerja).
3. Halaman tetap di tempat; isian tidak hilang.
4. Uji penolakan server dari DevTools Console:

```js
fetch('/surat-izin-sakit/pdf', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-TOKEN': document.querySelector('input[name=_token]').value}, body:'data[nama]='}).then(r => console.log(r.status))
```

Respons berupa pengalihan; di tab Network terlihat server menolak isian kosong.

5. Unduh sebelas kali dalam semenit: percobaan ke-11 menampilkan halaman "Terlalu banyak permintaan".
6. Tunggu beberapa menit tanpa menyentuh halaman, lalu unduh: bila sesi berakhir, muncul halaman kedaluwarsa (uji dengan menghapus cookie sesi lalu unduh).
7. Tab Network: tidak ada permintaan yang membawa PDF ke disk Anda selain unduhan itu; periksa `storage/` tidak berisi berkas surat baru.

### C.4 Tes dan commit (20 menit)

```bash
vendor/bin/pest tests/Feature/LetterPdfTest.php
vendor/bin/pint && composer analyse
git add -A && git commit -m "feat: endpoint unduh PDF dengan validasi ulang, pembatasan laju, dan pemulihan isian"
```

Yang diuji: PDF valid (awalan `%PDF-`, akhiran `%%EOF`, header unduhan) untuk setiap surat; isi PDF memuat nama penanda tangan (butuh `smalot/pdfparser`); validasi (isian kosong, tanggal terbalik, pilihan tidak valid, nilai bukan teks, NIK bukan 16 angka, data bukan larik); kunci asing diabaikan; 404 untuk surat draf dan slug asing; pembatasan laju beserta halaman 429; form memuat token CSRF dan atribut `name`; pemulihan isian.

**Cek selesai C**
- [ ] Unduhan bekerja dari formulir, termasuk ketikan terakhir
- [ ] Server menolak isian tidak valid dan mengembalikan isian
- [ ] Sebelas unduhan dalam semenit menghasilkan 429

---

## D. S4-03b Sembilan surat lain (2,5 jam)

Kesembilan surat sudah ditulis dalam bentuk kelas definisi dengan data contoh. Pekerjaan Anda: memasukkannya, memeriksanya terhadap pedoman surat resmi (S7-03 akan mengulang di hari 7, jadi hari ini cukup tinjauan pertama), dan menyesuaikan bila perlu.

### D.1 Salin dan seed (15 menit)

```bash
cp database/seeders/Letters/*.php        <proyek>/database/seeders/Letters/
cp database/seeders/LetterTypeSeeder.php <proyek>/database/seeders/
cp tests/Unit/LetterDefinitionsTest.php  <proyek>/tests/Unit/
cp tests/Feature/LetterCatalogTest.php tests/Feature/HomeCatalogCountTest.php <proyek>/tests/Feature/
cp -r docs/contoh-hasil                      <proyek>/docs/
cp docs/adr/0004-ekspor-pdf-dompdf.md        <proyek>/docs/adr/

php artisan migrate:fresh --seed
vendor/bin/pest tests/Unit/LetterDefinitionsTest.php tests/Feature/LetterCatalogTest.php
```

`Fields.php` adalah pembantu kecil (`text`, `textarea`, `date`, `select`, `nik`, `placeAndDate`, `recipient`) agar kelas surat ringkas dan konsisten; hasilnya array biasa yang sama dengan `field_schema`.

### D.2 Isi 10 surat

| Slug | Kategori | Ciri khusus |
|---|---|---|
| `surat-izin-tidak-masuk-sekolah` | Izin | Ditulis orang tua/wali; blok data siswa; alasan sakit atau keperluan keluarga |
| `surat-izin-tidak-masuk-kerja` | Izin | Blok identitas; rekan pengganti opsional |
| `surat-izin-sakit` | Izin | Dibuat hari 2; lampiran surat dokter bersyarat |
| `surat-lamaran-kerja` | Pekerjaan | Baris Lampiran dan Hal; data diri rata; daftar dokumen opsional |
| `surat-pengunduran-diri` | Pekerjaan | Tanggal efektif harus sama atau setelah tanggal surat |
| `surat-permohonan-cuti` | Pekerjaan | Tanggal masuk kembali harus setelah tanggal selesai |
| `surat-pengajuan-magang` | Pekerjaan | Magang atau PKL (perihal ikut berubah); periode harus berurutan |
| `surat-kuasa` | Administrasi | Judul; dua penanda tangan; NIK 16 angka; tanggal di bawah |
| `surat-pernyataan` | Administrasi | Judul; NIK; isi pernyataan bebas; tanggal di bawah |
| `surat-keterangan-domisili` | Administrasi | Judul dan nomor; Ketua RT dan "Mengetahui" Ketua RW opsional |

Sebaran kategori: Izin 3, Pekerjaan 4, Administrasi 3 (diuji di `LetterCatalogTest`).

Slug surat tidak boleh sama dengan rute statis (`kategori`, `tentang`, `kontak`, `kebijakan-privasi`, `syarat-penggunaan`, `livewire`, `up`, `panduan`, `sitemap`, `robots`); tes memeriksanya.

### D.3 Tinjau tiap surat (1,25 jam, sekitar 8 menit per surat)

Untuk setiap surat: buka halamannya di browser dan ketik data dari `sample()` pada kelas definisinya (atau cukup gunakan tinker seperti langkah B.3 untuk menghasilkan PDF), baca pratinjau, lalu unduh PDF dan bandingkan dengan `docs/contoh-hasil/<slug>.pdf`.

**Daftar periksa format dan bahasa (PRD 6.3 dan 15):**

- [ ] Ejaan baku (PUEBI/EYD): huruf kapital awal kalimat dan nama; "di tempat" untuk alamat tujuan; "Yth." diikuti jabatan; "Dengan hormat," lalu isi; penutup "Demikian ... atas perhatian ... terima kasih"
- [ ] Format tanggal "18 November 2026"; tidak ada angka mentah seperti 2026-11-18
- [ ] Tidak ada sisa `{{`, `[Label]`, atau spasi sebelum tanda baca
- [ ] Surat pribadi (izin, lamaran, cuti) memakai "Hormat saya,"; surat resmi pejabat memakai jabatan sebagai penutup
- [ ] Nama penanda tangan sesuai pihak yang benar (mis. wali pada surat izin sekolah, bukan siswa)
- [ ] Satu halaman A4 pada data contoh

**Hal yang sengaja saya tandai untuk keputusan Anda:**

| Surat | Hal yang perlu diputuskan |
|---|---|
| Keterangan domisili | Kalimat pembuka memakai kota surat sebagai kota/kabupaten ("Kecamatan X, Bandung"); pada desa, kabupaten, atau "Desa" bukan "Kelurahan", sesuaikan templatenya. Format ini lazim tetapi kop dan nomor surat resmi berbeda per daerah, dan kop berlogo baru ada di Rilis 2 |
| Surat pernyataan | Kalimat penutup memuat kesediaan menerima konsekuensi. Ini kalimat baku, tetapi situs tidak memberi nasihat hukum; pastikan penafian jelas di halaman (hari 5). Surat bermaterai: penanda materai baru ada di Rilis 3, jadi panduan hari 5 perlu menyarankan menempel materai di atas tanda tangan |
| Surat kuasa | Dipakai untuk urusan umum. Untuk urusan tertentu (tanah, perusahaan) hukum dapat mensyaratkan akta notaris; masukkan catatan itu di panduan hari 5 |
| Izin sekolah | Berasumsi pengirimnya orang tua/wali. Siswa yang menulis sendiri sebaiknya memakai surat izin sakit |
| Cuti dan izin kerja | Jenis cuti dan alasan ditulis bebas dalam huruf kecil agar menyambung kalimat; petunjuknya sudah ada di teks bantuan |
| Lamaran dan magang | Baris "Lampiran" mengikuti isian pengguna; surat tidak membuat daftar dokumen bila kolomnya kosong |

Catat setiap koreksi tata bahasa lalu ubah di kelas definisinya (template ada di `body_template`), jalankan ulang `migrate:fresh --seed` dan tes. Tes `LetterDefinitionsTest` akan menjaga template dari kesalahan spasi dan tanda baca.

### D.4 Mengubah atau menambah surat (referensi untuk Sprint 2)

Menambah surat berikutnya cukup: salin satu kelas terdekat, ubah isinya, daftarkan di `LetterTypeSeeder::DEFINITIONS`. Tes kontrak (skema, kunci template, data contoh, PDF, SEO) otomatis berlaku untuk surat baru. Prompt vibecoding yang disarankan:

> Konteks: proyek Laravel 13. Berikut dua kelas definisi surat yang sudah ada (lampirkan `SuratPermohonanCuti` dan `SuratKuasa`) dan helper `Fields`. Tugas: buat kelas `SuratXxx` untuk (jenis surat). Aturan: implementasikan `LetterDefinition` (`definition()` dan `sample()`); gunakan hanya sintaks `{{ key }}`, `{{#if key}}`, `{{#if key == "nilai"}}`, `{{else}}`, `{{/if}}`; akhiri baris dengan `\` untuk memaksa baris baru pada blok `Label: nilai` (letakkan `\` di dalam blok `{{#if}}` untuk baris opsional); semua key di template harus ada di `field_schema`; tipe field hanya text, textarea, date, select; `meta_title` maks. 65 karakter dan `meta_description` 100 sampai 160 karakter; bahasa Indonesia baku sesuai PUEBI; slug tidak boleh `kategori`, `tentang`, `kontak`, `kebijakan-privasi`, `syarat-penggunaan`, `livewire`, `up`, `panduan`, `sitemap`, `robots`; data contoh harus lolos aturan validasi dan muat satu halaman A4. Keluarkan hanya isi berkas PHP.

Hasil AI **selalu** ditinjau manual (langkah D.3) sebelum diterbitkan.

### D.5 Commit

```bash
vendor/bin/pint && git add -A
git commit -m "feat: seed 10 jenis surat MVP dengan skema, template, dan data contoh"
```

**Cek selesai D**
- [ ] `migrate:fresh --seed` berhasil; beranda menampilkan 3, 4, dan 3 surat per kategori
- [ ] Setiap surat terbuka, pratinjaunya benar, dan PDF-nya satu halaman rapi
- [ ] Temuan tata bahasa tercatat dan sudah diperbaiki

---

## E. S4-04 Cadangan dan penutup (0,25 jam)

```bash
composer check
git push
```

- [ ] Pint, Larastan, dan seluruh tes lulus; CI hijau
- [ ] Definition of Done: berfungsi di 360 px dan desktop; teks Indonesia baku; tidak ada isian pengguna yang tersimpan di server (PDF dibuat di memori)
- [ ] Catat realisasi jam per tugas untuk retrospektif hari 7
- [ ] Lihat `storage/` dan `database/`: tidak ada berkas surat atau isian pengguna

Jumlah tes yang ditambahkan hari ini: 21 tes unit (13 tata letak renderer, 3 pemilih font, 5 definisi surat yang diulang untuk 10 surat) dan 26 tes Feature (14 PDF, 5 template PDF, 5 katalog, 2 beranda), sebagian berulang per surat lewat dataset.

---

## Bila waktu mepet

Cadangan hari ini hanya 0,25 jam. Urutan pemangkasan (selaras Rencana Sprint bagian 7 bila hanya 5 hari kerja):

1. Kurangi surat menjadi 6 dulu (izin sekolah, izin kerja, izin sakit, lamaran kerja, pengunduran diri, pernyataan). Cukup hapus empat kelas lain dari `LetterTypeSeeder::DEFINITIONS`; tes menyesuaikan, kecuali `LetterCatalogTest` yang memeriksa angka 10 dan sebaran 3/4/3 (ubah angkanya).
2. Lewati `smalot/pdfparser` dan tes isi PDF.
3. Tunda tinjauan tata bahasa mendalam ke hari 7 (S7-03); hari ini cukup memeriksa PDF terbentuk dan terbaca.

Jangan dipangkas: validasi ulang di server, pembatasan laju, dan tes injeksi. Itu syarat keamanan endpoint publik.

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| `Class "Barryvdh\DomPDF\Facade\Pdf" not found` | `composer require barryvdh/laravel-dompdf` belum dijalankan; jalankan lalu `php artisan optimize:clear` |
| Galat tulis di `storage/fonts` | Buat folder dan beri izin tulis: `mkdir -p storage/fonts && chmod -R ug+rw storage` |
| Huruf menjadi tanda tanya di PDF | Karakter di luar Windows-1252 padahal font inti terpilih; periksa `PdfFontSelector` dan pastikan DejaVu Serif tersedia di instalasi DomPDF |
| PDF kosong atau gaya tidak terpakai | DomPDF hanya mendukung CSS 2.1. Hindari flex, grid, dan variabel CSS di `pdf/letter.blade.php` |
| Tanda tangan terpisah dari isi | Pastikan `div.keep` ada di template dan tidak ada elemen lain yang memaksa pindah halaman |
| Tombol Unduh PDF selalu menampilkan galat padahal formulir terisi | Isian belum lolos aturan (mis. NIK bukan 16 angka, tanggal selesai sebelum mulai); periksa pesan galat pada kolom |
| Unduhan tidak mengirim ketikan terakhir | Atribut `name="data[...]"` hilang dari kontrol; pastikan `letter-field.blade.php` versi terbaru |
| Halaman 419 saat unduh | Token CSRF kedaluwarsa atau cookie sesi diblokir; muat ulang halaman |
| Semua tes Feature gagal dengan galat Vite | `tests/Pest.php` versi baru belum disalin (menambahkan `withoutVite()`) |
| `Rate limit` tidak berlaku atau berlaku untuk semua orang | Di belakang Cloudflare atau proxy, `$request->ip()` bisa selalu IP proxy; atur trusted proxies (hari 6/7) |
| Larastan: "Call to an undefined static method" pada seeder | Kelas definisi harus `implements LetterDefinition` |
| Tes dataset `LetterDefinitions` gagal soal spasi sebelum tanda baca | Periksa spasi di sekitar `{{#if}}` pada template yang disebut tes; letakkan koma di dalam blok bersyarat bila perlu |
| Surat panjang (lamaran dengan banyak dokumen) lebih dari satu halaman | Wajar; PDF otomatis dua halaman dan tanda tangan ikut paragraf terakhir. Pada data contoh seharusnya tetap satu halaman |

## Catatan untuk hari-hari berikut

- **Hari 5 (SEO dan konten):** `guide_content` dan FAQ 10 surat ditulis berbantuan AI dan ditinjau manual (S5-03). Catatan konten yang sudah teridentifikasi: materai untuk surat pernyataan, akta notaris untuk kuasa tertentu, perbedaan kelurahan/desa, serta penafian "bukan nasihat hukum". Slug surat sudah final; jangan diubah setelah sitemap dikirim.
- **Hari 6 (kualitas, performa, keamanan):** (1) ukur waktu pembuatan PDF (target di bawah 1 detik di server kecil) dan batas memori PHP; (2) atur trusted proxies agar rate limit memakai IP pengunjung; (3) pertimbangkan batas ukuran permintaan unduhan; (4) tinjau CSP terhadap Alpine inline (catatan hari 3).
- **Hari 7 (rilis):** server perlu ekstensi PHP `dom` dan `mbstring`, folder `storage/fonts` yang bisa ditulis, dan memuat ulang cache konfigurasi setelah deploy. **Pelacak galat (Sentry, Nightwatch) harus diatur agar tidak merekam isi permintaan `data`**: kalau tidak, isian pengguna bisa tersimpan di layanan pihak ketiga dan melanggar pernyataan privasi. Pernyataan di Kebijakan Privasi tetap: isian diproses di server untuk pratinjau dan PDF tetapi tidak disimpan.
- **Sprint review (hari 7):** "10 surat menghasilkan PDF valid dengan data contoh" sudah dijaga otomatis oleh `LetterPdfTest`; tinggal catat hasilnya. Ukur juga alur beranda sampai unduh (target di bawah 90 detik).
- **Rilis 2:** DOCX cukup menambah pembaca baru untuk `RenderedLetter`; kop dan logo memakai `format_options.has_letterhead` yang sudah diisi pada surat kuasa, pernyataan, domisili, dan magang sesuai PRD 6.4.
