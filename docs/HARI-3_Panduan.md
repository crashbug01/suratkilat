# Panduan Hari 3: Formulir dan Pratinjau (6 jam)

Sprint 1 SuratKilat, MVP Rilis 1. Acuan: Rencana Sprint bagian 4 dan 5, PRD 6.2 (FR-02, FR-03, FR-04, FR-06), 8 (alur pengguna), 9 (non-fungsional), 10.5 (rute), 10.7 (keputusan UI), use case UC-01, UC-04, UC-05, UC-07.

**Prasyarat:** Hari 1 dan 2 selesai (CI hijau, surat izin sakit terseed, renderer dan builder teruji).

**Hasil akhir hari ini:** alur isi, lihat, salin berfungsi di halaman surat (`/surat-izin-sakit`), beranda dan halaman kategori jadi, semuanya nyaman di layar 360 px.

## Cara kerja (baca dulu, 10 menit)

```
GET /surat-izin-sakit
   │  Route::bind('letterType')  → hanya surat terbit, selain itu 404
   ▼
LetterTypeController ──► letters/show.blade.php ──► <livewire:letter-generator>
                                                          │
 ┌────────────────────────────────────────────────────────┴──────────────────────────────┐
 │ LetterGenerator (state: data[], touched[])                                            │
 │   mount()        ◄─ FieldSchemaBuilder::defaults()                                    │
 │   fields         ─► <x-letter-field> × N      (form, label, galat, aksesibilitas)     │
 │   updated()      ─► Validator (semua field) ─► galat hanya untuk field "disentuh"     │
 │   previewLetter  ─► LetterRenderer(preview: true) ─► <x-letter-document> di kartu .paper│
 │   copyText       ─► LetterRenderer(final).toText()   (kosong bila belum lengkap)      │
 └───────────────────────────────────────────────────────────────────────────────────────┘
```

Lima keputusan desain (dicatat di `docs/adr/0003-form-dinamis-livewire.md`):

1. **Galat hanya untuk field yang disentuh.** Formulir tidak langsung merah saat dibuka, tetapi semua field tetap divalidasi ulang di tiap perubahan sehingga galat lintas-field (tanggal selesai vs mulai) selalu mutakhir.
2. **Teks salin dibawa di atribut `data-text`.** Penyalinan terjadi sinkron saat klik. Cara lain (menunggu respons server baru menyalin) rawan diblokir Safari karena gestur pengguna sudah lewat.
3. **Halaman dirender controller, bukan komponen halaman penuh.** Livewire hanya menangani alatnya; SEO, layout, dan caching halaman tetap di Blade.
4. **`Route::bind` hanya mengembalikan surat terbit.** Surat draf dan slug asing menghasilkan 404 (prasyarat UC-04).
5. **Nama helper komponen bukan `rules`, `messages`, atau `validationAttributes`.** Livewire memanggil method bernama itu secara otomatis; helper privat dengan nama sama akan error.

## Ringkasan jadwal

Total 6 jam. Pengerjaan S3-04 dipecah dua karena halaman surat harus ada sebelum komponen bisa dilihat.

| Urutan | Tugas | Jam | Hasil |
|---|---|---|---|
| 1 | S3-04a Rute dan halaman jenis surat | 0,75 | `/surat-izin-sakit` terbuka, 404 untuk surat draf |
| 2 | S3-01 LetterGenerator: formulir dan validasi | 2,0 | Form dinamis, galat Indonesia |
| 3 | S3-02 Pratinjau langsung dan tab mobile | 1,5 | Pratinjau debounce, tab Formulir/Pratinjau |
| 4 | S3-03 Tombol Salin | 0,5 | Teks surat tersalin ke clipboard |
| 5 | S3-04b Halaman kategori dan katalog beranda | 0,75 | `/kategori/{slug}`, beranda bertautan |
| 6 | S3-05 Perapian tampilan dan penutup | 0,5 | Kertas A4, uji 360 px, CI hijau |

S3-04 total = 0,75 + 0,75 = 1,5 jam sesuai rencana.

## Isi paket file

Struktur meniru proyek Laravel. Berkas bertanda (menimpa) menggantikan versi Hari 1 atau 2.

```
app/Livewire/LetterGenerator.php
app/Http/Controllers/{LetterType,Category}Controller.php
app/Http/Controllers/HomeController.php               (menimpa)
app/Models/{LetterType,LetterCategory}.php            (menimpa; tambah getRouteKeyName)
app/Providers/AppServiceProvider.php                  (menimpa; Route::bind)
routes/web.php                                        (menimpa)
lang/id/validation.php
resources/css/app.css                                 (menimpa; .paper diperbaiki)
resources/views/home.blade.php                        (menimpa; katalog bertautan)
resources/views/letters/show.blade.php
resources/views/categories/show.blade.php
resources/views/components/{letter-field,breadcrumb}.blade.php
resources/views/livewire/letter-generator.blade.php
resources/views/livewire/letter-generator/{form,preview,actions}.blade.php
tests/Feature/{LetterGenerator,LetterTypePage,CategoryPage,HomeCatalogLinks,ValidationLang}Test.php
docs/adr/0003-form-dinamis-livewire.md
```

**Status pengujian paket ini (jujur):** semua berkas PHP lolos pemeriksaan sintaks (`php -l`). Hari ini tidak ada logika murni baru yang bisa dijalankan di sandbox: kodenya bergantung pada Livewire, Blade, dan Laravel, sehingga **tes Feature dan tampilan belum pernah dijalankan**. Anggap hari ini sebagai kode yang sudah ditinjau tetapi belum dieksekusi; kegagalan kecil pada pertama kali dijalankan wajar. Panduan menyertakan tabel masalah umum. Saya juga memverifikasi lewat pencarian bahwa Livewire v4.2.0 menambah dukungan Laravel 13; detail API Livewire 4 lainnya belum saya uji di proyek.

---

## Persiapan (5 menit)

```bash
composer show livewire/livewire | grep versions    # harus 4.2 atau lebih baru untuk Laravel 13
git status                                         # pastikan bersih
git checkout -b hari-3                             # opsional, bila ingin PR
```

Bila `composer show` menunjukkan versi lebih lama, jalankan `composer update livewire/livewire`.

---

## 1. S3-04a Rute dan halaman jenis surat (0,75 jam)

### 1.1 Salin berkas (5 menit)

```bash
cp app/Models/*.php                                  <proyek>/app/Models/
cp app/Providers/AppServiceProvider.php              <proyek>/app/Providers/
cp app/Http/Controllers/LetterTypeController.php    <proyek>/app/Http/Controllers/
cp routes/web.php                                    <proyek>/routes/
cp resources/views/components/breadcrumb.blade.php   <proyek>/resources/views/components/
mkdir -p <proyek>/resources/views/letters && cp resources/views/letters/show.blade.php <proyek>/resources/views/letters/
```

Sementara itu `routes/web.php` sudah merujuk `CategoryController` yang belum ada; salin juga controller kategori agar aplikasi tidak error:

```bash
cp app/Http/Controllers/CategoryController.php <proyek>/app/Http/Controllers/
```

(Halaman kategorinya baru ditampilkan di langkah 5; sampai saat itu `/kategori/...` error karena view belum ada. Jangan dibuka dulu.)

### 1.2 Pahami (20 menit)

| Bagian | Yang perlu dipahami |
|---|---|
| `getRouteKeyName()` di kedua model | URL memakai slug, jadi `route('letter.show', $type)` menghasilkan `/surat-izin-sakit` |
| `Route::bind('letterType', ...)` | Satu tempat yang menentukan surat mana yang boleh diakses publik; hari 4 (`POST /{letterType}/pdf`) otomatis ikut aman |
| Rute `/{letterType}` di paling akhir | Dengan regex slug. Rute di atasnya (`/`, `/kategori/...`, hari 5: `/sitemap.xml`, `/tentang`) menang lebih dulu |
| `letters/show.blade.php` | H1, breadcrumb, intro, tempat alat, lalu bagian panduan dan FAQ yang tampil otomatis bila datanya ada (diisi hari 5) |

**Slug yang dilarang** untuk surat: `kategori`, `tentang`, `kontak`, `kebijakan-privasi`, `syarat-penggunaan`, `livewire`, `up`. Rute statis menang lebih dulu, jadi surat dengan slug itu tidak akan pernah terbuka. Ingat saat menyeed surat hari 4.

### 1.3 Coba (15 menit)

Komponen Livewire belum ada, jadi halaman akan error pada `<livewire:letter-generator>`. Untuk mengecek rute, sementara beri komentar baris itu, buka `http://localhost:8000/surat-izin-sakit`, lalu kembalikan. Periksa:

- Judul dan intro tampil, breadcrumb benar.
- `/surat-tidak-ada` menghasilkan 404.
- Ubah `is_published` surat izin sakit menjadi `false` di tinker lalu buka lagi: harus 404. Kembalikan ke `true`.

### 1.4 Commit

```bash
git add -A && git commit -m "feat: halaman jenis surat dengan binding hanya surat terbit"
```

**Cek selesai S3-04a**
- [ ] Surat terbit terbuka, draf dan slug asing 404
- [ ] Rute slug dinamis ada di paling akhir

---

## 2. S3-01 LetterGenerator: formulir dan validasi (2 jam)

### 2.1 Salin berkas (10 menit)

```bash
mkdir -p <proyek>/app/Livewire <proyek>/lang/id <proyek>/resources/views/livewire/letter-generator
cp app/Livewire/LetterGenerator.php                                <proyek>/app/Livewire/
cp lang/id/validation.php                                          <proyek>/lang/id/
cp resources/views/components/letter-field.blade.php               <proyek>/resources/views/components/
cp resources/views/livewire/letter-generator.blade.php             <proyek>/resources/views/livewire/
cp resources/views/livewire/letter-generator/form.blade.php        <proyek>/resources/views/livewire/letter-generator/
```

Berkas `preview` dan `actions` sengaja belum disalin; tampilan induk memakai `@includeIf` sehingga aman. Pada tahap ini tab Pratinjau di mobile masih kosong, itu wajar.

### 2.2 Anatomi komponen (40 menit)

| Bagian | Fungsi |
|---|---|
| `#[Locked] public int $letterTypeId` | Klien tidak bisa mengganti surat yang sedang diisi |
| `public array $data` | Isian; kuncinya sama dengan key field (`data.nama`) |
| `#[Locked] public array $touched` | Field yang sudah disentuh; hanya server yang boleh mengubah |
| `mount()` | Mengisi `data` dari `FieldSchemaBuilder::defaults()` (mis. tanggal hari ini) |
| `updated($name)` | Hook Livewire tiap properti berubah: tandai disentuh lalu `refreshErrors()` |
| `refreshErrors()` | Validasi semua field, tetapi hanya tambahkan galat bila field sudah disentuh |
| `showMissing()` | Tandai semua field disentuh (dipakai tombol Salin, hari 4 tombol PDF) |
| `#[Computed] fields, letterType, ...` | Dihitung sekali per permintaan, tidak ikut dikirim ke browser |

Pada `letter-field.blade.php`:

| Pilihan | Alasan |
|---|---|
| `wire:model.live.debounce.400ms` untuk teks dan textarea | Pratinjau ikut berubah tanpa permintaan di tiap ketukan |
| `wire:model.live` untuk tanggal dan pilihan | Sekali pilih, langsung kirim |
| `aria-required`, `aria-invalid`, `aria-describedby`, `role="alert"` pada galat | Aksesibilitas (WCAG 2.1 AA, PRD 9) |
| Kelas `min-h-11` | Target sentuh minimal 44 px (PRD 10.7) |
| `novalidate` dan `@submit.prevent` pada form | Tidak ada pengiriman form; validasi sepenuhnya milik komponen |
| `wire:key` pada pembungkus field | Livewire melacak elemen dengan benar saat DOM diperbarui |

### 2.3 Jalankan dan uji manual (45 menit)

Hapus komentar baris `<livewire:letter-generator ...>` bila tadi dikomentari, lalu:

```bash
composer run dev
```

Buka `/surat-izin-sakit` dan periksa:

1. Semua 10 field tampil dengan label, tanda `*`, placeholder, dan teks bantuan; tanggal berisi hari ini; "Surat keterangan dokter" bernilai "Tidak ada".
2. Ketik di "Nama lengkap" lalu hapus: muncul "Nama lengkap wajib diisi." Isi lagi: galat hilang.
3. Kolom lain yang belum disentuh (mis. Kota) **tidak** merah.
4. Isi "Tidak hadir mulai" 20 November dan "Sampai dengan" 19 November: muncul "Sampai dengan tanggal harus sama dengan atau setelah Tidak hadir mulai tanggal." Ubah tanggal mulai ke 18 November: galat tanggal selesai hilang tanpa menyentuh kolomnya.
5. Keyboard saja: Tab bergerak berurutan, fokus terlihat jelas.
6. Buka DevTools, tab Network: tiap berhenti mengetik terlihat satu permintaan `livewire/update`, bukan satu per huruf.

### 2.4 Tes dan commit (20 menit)

```bash
cp tests/Feature/LetterGeneratorTest.php tests/Feature/ValidationLangTest.php <proyek>/tests/Feature/
vendor/bin/pest tests/Feature/ValidationLangTest.php
vendor/bin/pest tests/Feature/LetterGeneratorTest.php --filter="field|galat|tanggal|showMissing|nilai awal|jenis surat"
```

Tes pratinjau dan salin di berkas yang sama baru lulus setelah langkah 3 dan 4; filter di atas memilih yang relevan sekarang.

```bash
vendor/bin/pint && git add -A
git commit -m "feat: LetterGenerator dengan formulir dinamis dan validasi berbahasa Indonesia"
```

**Cek selesai S3-01**
- [ ] Formulir dibangun penuh dari skema; tidak ada kode khusus surat izin sakit
- [ ] Galat Indonesia muncul hanya pada field yang disentuh
- [ ] Galat lintas-field (tanggal) mutakhir otomatis

---

## 3. S3-02 Pratinjau langsung dan tab mobile (1,5 jam)

### 3.1 Salin berkas (5 menit)

```bash
cp resources/views/livewire/letter-generator/preview.blade.php <proyek>/resources/views/livewire/letter-generator/
cp resources/css/app.css <proyek>/resources/css/app.css
```

`app.css` hanya berubah di kelas `.paper` (menambah `overflow-wrap`). Jalankan ulang `npm run dev` bila perlu.

### 3.2 Pahami (25 menit)

- **Pratinjau** memakai `renderFor(..., preview: true)`: field wajib kosong tampil sebagai `[Nama lengkap]`, sehingga pengunjung langsung melihat apa yang masih perlu diisi.
- **`<x-letter-document>`** dari Hari 2 dibungkus `class="paper ..."`. Kelas `.paper` memberi rasio A4 sebagai tinggi minimal; surat yang panjang memanjangkan kertas, tidak terpotong.
- **Tab di mobile (Alpine)**: state `tab` ada di `x-data` pada akar komponen. Panel memakai `class="lg:block"` ditambah `:class="tab === ... ? 'block' : 'hidden'"`. Di layar `lg` ke atas aturan `lg:block` mengalahkan `hidden`, jadi dua panel tampil berdampingan dan tab disembunyikan (`lg:hidden`). Di bawah `lg` hanya satu panel tampil.
- **Kolom pratinjau lengket** di desktop: `lg:sticky lg:top-4` dengan `max-h` dan `overflow-y-auto` agar kertas yang lebih tinggi dari layar tetap bisa digulir.
- Tombol "Lihat pratinjau surat" di bawah formulir (hanya mobile) berpindah tab dan menggulir ke atas.
- Bila renderer melempar galat (template rusak), pratinjau menampilkan pesan galat dan kejadiannya dicatat lewat `report()`, halaman tidak runtuh.

### 3.3 Uji manual (40 menit)

1. Desktop: formulir kiri, kertas kanan. Ketik nama: pratinjau berubah setelah jeda sekitar 0,4 detik; `[Nama lengkap]` berganti nama (juga di tanda tangan).
2. Pilih "Surat keterangan dokter: Ada, dilampirkan": kalimat lampiran muncul. Isi "Sampai dengan": frasa "sampai dengan" muncul. Kosongkan: hilang.
3. Ketik `<b>tes</b>` di nama: tampil sebagai teks, bukan tebal (escape bekerja).
4. DevTools mode ponsel lebar 360 px: hanya satu panel tampil, tab Formulir dan Pratinjau berpindah, tombol "Lihat pratinjau" berfungsi. Pindah tab tidak menghapus isian.
5. Perbesar jendela melewati 1024 px saat berada di tab Pratinjau: kedua panel tampil.

### 3.4 Tes dan commit (20 menit)

```bash
vendor/bin/pest tests/Feature/LetterGeneratorTest.php --filter="pratinjau|escape"
vendor/bin/pint && git add -A
git commit -m "feat: pratinjau surat langsung dengan tab Formulir/Pratinjau di mobile"
```

**Cek selesai S3-02**
- [ ] Pratinjau berubah saat mengetik, dengan debounce
- [ ] Tab bekerja di 360 px dan menghilang di desktop
- [ ] Isian berisi HTML tampil sebagai teks

---

## 4. S3-03 Tombol Salin (0,5 jam)

### 4.1 Salin berkas (2 menit)

```bash
cp resources/views/livewire/letter-generator/actions.blade.php <proyek>/resources/views/livewire/letter-generator/
```

### 4.2 Cara kerja (10 menit)

| Keadaan | Perilaku |
|---|---|
| Isian belum lengkap | `data-text` kosong. Klik: `showMissing()` menampilkan semua galat dan tab kembali ke Formulir. Tombol tidak dinonaktifkan agar pengguna selalu mendapat umpan balik, bukan tombol mati tanpa penjelasan |
| Isian lengkap | `data-text` berisi `toText()` surat final (tanpa penanda `[Label]`). Klik menyalin lewat `navigator.clipboard`, tombol berubah "Tersalin" 2 detik |
| Teks status | "Surat siap disalin." atau "Lengkapi kolom wajib..." dengan `aria-live="polite"` |

Catatan: `navigator.clipboard` hanya tersedia di HTTPS dan `localhost`. Pada produksi hari 7 (HTTPS) tidak masalah. Bila Anda menguji lewat IP jaringan lokal di HP tanpa HTTPS, tombol Salin tidak akan menyalin; itu keterbatasan browser, bukan bug.

### 4.3 Uji manual (13 menit)

1. Belum diisi, klik Salin: tampil galat wajib pada Kota, Ditujukan kepada, dan Nama lengkap; di mobile tab pindah ke Formulir.
2. Isi ketiganya: teks status berubah "Surat siap disalin."
3. Klik Salin lalu tempel ke aplikasi catatan: bentuknya sama dengan contoh di panduan Hari 2 bagian 4.4, tanpa tanda `[...]`.
4. Uji ukur waktu: dari membuka halaman sampai teks tersalin harus di bawah 90 detik (metrik PRD bagian 3; PDF menyusul hari 4).

### 4.5 Commit

```bash
vendor/bin/pest tests/Feature/LetterGeneratorTest.php --filter="salin"
git add -A && git commit -m "feat: tombol salin teks surat"
```

**Cek selesai S3-03**
- [ ] Salin berfungsi hanya saat lengkap, dan membantu pengguna menemukan yang kurang

---

## 5. S3-04b Halaman kategori dan katalog beranda (0,75 jam)

### 5.1 Salin berkas (5 menit)

```bash
mkdir -p <proyek>/resources/views/categories
cp resources/views/categories/show.blade.php <proyek>/resources/views/categories/
cp resources/views/home.blade.php            <proyek>/resources/views/
cp app/Http/Controllers/HomeController.php   <proyek>/app/Http/Controllers/
cp tests/Feature/{CategoryPageTest,LetterTypePageTest,HomeCatalogLinksTest}.php <proyek>/tests/Feature/
```

### 5.2 Pahami (15 menit)

- **Beranda**: tiap kartu kategori sekarang memuat judul bertautan ke `/kategori/{slug}` dan daftar surat terbit bertautan ke halaman surat. Satu query dengan eager loading (tanpa N+1), hanya surat terbit.
- **`/kategori/{slug}`** (UC-01): H1, deskripsi, kartu surat; pesan ramah bila kategori kosong. `letterCategory` memakai binding implisit via slug (kategori tidak punya status terbit).
- Tautan internal antar surat terkait (S5-06) dikerjakan hari 5; struktur halaman sudah siap menampungnya.

### 5.3 Uji manual (15 menit)

- Beranda → klik "Surat Izin" → halaman kategori menampilkan "Surat Izin Sakit" → klik → halaman alat.
- Klik logo di header kembali ke beranda; breadcrumb di halaman surat berfungsi.
- Buat kategori kosong di tinker dan buka halamannya: pesan "Belum ada surat di kategori ini".

### 5.4 Tes dan commit (10 menit)

```bash
vendor/bin/pest tests/Feature
git add -A && git commit -m "feat: halaman kategori dan katalog beranda bertautan"
```

**Cek selesai S3-04b**
- [ ] Alur beranda → kategori → surat berfungsi
- [ ] Seluruh tes lama (Hari 1 dan 2) tetap lulus

---

## 6. S3-05 Perapian dan penutup (0,5 jam)

### 6.1 Periksa tampilan (15 menit)

Daftar periksa visual dan aksesibilitas, sesuai Definition of Done (360 px dan desktop):

- [ ] Lebar 360 px dan 320 px: tidak ada scroll horizontal; teks tidak terpotong
- [ ] Kertas pratinjau berproporsi A4, bayangan halus, teks serif (Times); surat panjang memanjangkan kertas
- [ ] Jarak antarfield konsisten; galat terbaca (merah di atas putih) dan tidak menggeser tata letak secara mengganggu
- [ ] Target sentuh (input, select, tombol, tautan breadcrumb dan daftar surat) minimal 44 px
- [ ] Fokus keyboard terlihat di semua kontrol; urutan Tab logis (form, lalu tombol pratinjau, lalu Salin)
- [ ] Zoom 200%: tata letak tetap bisa dipakai
- [ ] Jalankan Lighthouse (Chrome DevTools, mode mobile) sebagai pengukuran awal; **catat angkanya**, jangan dikejar dulu (perbaikan di hari 6)

Penyesuaian kecil yang umum: tambah jarak (`gap-*`, `mt-*`), perbesar padding kertas di mobile, ubah ukuran teks `text-[13px]` pada `preview.blade.php`. Jangan menambah CSS kustom di luar `.paper` (PRD 10.7).

### 6.2 Kualitas dan penutup (15 menit)

```bash
composer check
git push
```

- [ ] Pint, Larastan, dan seluruh tes lulus
- [ ] CI hijau
- [ ] Definition of Done: berfungsi di 360 px dan desktop; teks Indonesia baku; tidak ada isian yang tersimpan di server
- [ ] Catat realisasi jam per tugas untuk retrospektif hari 7

Tes Feature hari ini: 26 (generator 13, halaman surat 7, kategori 4, katalog beranda 1, bahasa validasi 1).

---

## Bila waktu mepet

Hari 3 tidak punya cadangan terjadwal. Urutan pemangkasan:

1. Tunda `ValidationLangTest` dan `HomeCatalogLinksTest` ke awal hari 4.
2. Lewati tombol "Lihat pratinjau surat" di akhir formulir (tab di atas sudah cukup).
3. Sederhanakan halaman kategori menjadi daftar tautan polos; kartunya dipercantik di hari 6.

Jangan dipangkas: `Route::bind` hanya surat terbit, galat berbahasa Indonesia, dan syarat lengkap sebelum salin; ketiganya dipakai ulang tombol PDF di hari 4.

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| `Unable to find component: [letter-generator]` | Komponen berbasis kelas harus di `app/Livewire/LetterGenerator.php` dengan namespace `App\Livewire`. Pada Livewire 4, `make:livewire` secara bawaan membuat komponen satu-berkas; paket ini memakai bentuk kelas, jadi cukup salin berkasnya, jangan generate ulang. Bila tetap tidak terdeteksi, cek `config/livewire.php` (`class_namespace`) dan jalankan `php artisan optimize:clear` |
| Formulir tampil tetapi tidak merespons ketikan | JS Livewire tidak termuat. Pastikan halaman memuat komponen (Livewire menyuntik skripnya otomatis) dan tidak ada galat di Console. Hapus `public/build` lama dan jalankan `npm run dev` |
| Tab tidak berpindah atau semua panel tampil | Alpine tidak aktif; sama dengan di atas. Cek Console untuk `x-data` galat |
| Galat `View [livewire.letter-generator.form] not found` | Berkas `form.blade.php` belum disalin ke `resources/views/livewire/letter-generator/` |
| `Method ... rules does not exist` atau galat aneh saat validasi | Jangan mengganti nama helper `schemaRules`, `schemaAttributes` menjadi `rules`, `messages`, atau `validationAttributes` (dipanggil otomatis oleh Livewire) |
| Pesan galat berbunyi `validation.required` | `lang/id/validation.php` belum ada atau `APP_LOCALE` bukan `id`; jalankan `php artisan config:clear` |
| Pesan tanggal tidak menyebut nama field lain | Nama atribut belum dipetakan; pastikan `schemaAttributes()` diteruskan ke `Validator::make` |
| `/surat-izin-sakit` 404 padahal sudah diseed | `is_published` bernilai `false`, atau `Route::bind` belum aktif (periksa `AppServiceProvider`) |
| Halaman `/kategori/x` melempar galat view | `categories/show.blade.php` belum disalin |
| Tombol Salin tidak menyalin di HP | Halaman bukan HTTPS; `navigator.clipboard` memerlukan konteks aman |
| Kelas daisyUI (`tabs-box`, `collapse`) tidak bergaya | Pastikan daisyUI v5 (`npm ls daisyui`); nama kelas `tabs-box` berasal dari v5 |
| Tes: `assertSeeLivewire` tidak dikenal | Gunakan `assertSee('wire:id', false)` sebagai pengganti |
| Tes tanggal gagal sekitar tengah malam | Tes nilai awal hanya memeriksa format tanggal; bila Anda menambah tes baru, hindari membandingkan dengan `now()` |

## Catatan untuk hari-hari berikut

- **Hari 4 (PDF):** tombol Unduh PDF diletakkan di `actions.blade.php` (ada komentar penandanya) dan memakai syarat `$this->isComplete` yang sama. Endpoint `POST /{letterType}/pdf` otomatis hanya melayani surat terbit berkat `Route::bind`, dan wajib memvalidasi ulang dengan `FieldSchemaBuilder::rules($schema)` (tanpa awalan). Markup `<x-letter-document>` sengaja tanpa flex/grid agar bisa dipakai DomPDF; gaya kertas ada di CSS, jadi template PDF perlu gaya inline sendiri.
- **Hari 5 (SEO dan konten):** `guide_content` dirender sebagai Markdown aman (HTML mentah dibuang, tautan tidak aman ditolak) dan memakai kelas `prose`; pasang `@tailwindcss/typography` di sana agar tampil rapi. Kebijakan Privasi harus menyatakan bahwa isian **diproses** di server untuk pratinjau (setiap ketukan terkirim ke server lewat Livewire) tetapi **tidak disimpan**; pernyataan "tidak dikirim ke pihak ketiga" tetap benar selain layanan iklan.
- **Hari 6 (keamanan dan performa):** tiga hal. (1) Endpoint `livewire/update` perlu rate limiting dan batas ukuran, karena tiap jeda ketikan memicu permintaan. (2) Ekspresi Alpine inline (`@click`, `x-data`) memerlukan `unsafe-eval` pada CSP dengan build Alpine standar; bila ingin CSP ketat, periksa dokumentasi Livewire/Alpine untuk build yang kompatibel CSP **sebelum** menyusun header CSP. (3) JavaScript Livewire dan Alpine hanya dimuat di halaman surat, sehingga beranda dan halaman statis tetap ringan; pertahankan itu.
- **Ide yang sengaja ditunda:** penyorotan visual untuk penanda `[Label]` di pratinjau (butuh renderer yang mengembalikan segmen bertanda), dan draf tersimpan di browser (Rilis 2, FR-11).
