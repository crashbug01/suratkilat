# Panduan Hari 2: Mesin Template (6 jam)

Sprint 1 SuratKilat, MVP Rilis 1. Acuan: Rencana Sprint bagian 4 dan 5, PRD 6.3 (aturan format surat), 10.2 (pola template berbasis definisi), 10.3 (struktur aplikasi), 13 (pengujian).

**Prasyarat:** Hari 1 selesai (proyek berjalan, migrasi, model, CI hijau).

**Hasil akhir hari ini:** satu surat (izin sakit) tampil lewat renderer, teruji. Dari data di database, kode bisa menghasilkan definisi formulir, aturan validasi, dan teks surat berformat baku Indonesia, tanpa satu baris pun kode khusus untuk surat itu.

## Cara kerja mesin (baca dulu, 10 menit)

```
letter_types.field_schema ──► FieldSchemaBuilder ──► definisi form + aturan validasi + nilai awal   (hari 3: formulir)
                                       │
letter_types.body_template ─► TemplateParser ──► pohon template ─┐
letter_types.format_options ─────────────────────────────────────┤
isian pengguna (array) ──────────────────────────────────────────┴► LetterRenderer ► RenderedLetter
                                                                                       │
                                            ┌──────────────────────────────────────────┼──────────────┐
                                       toText() (salin)                      Blade (pratinjau)      PDF (hari 4)
```

Tiga keputusan desain yang perlu Anda pahami karena memengaruhi hari 3 sampai 7:

1. **Struktur baku dipisah dari isi.** Tempat-tanggal, Nomor/Lampiran/Hal, alamat tujuan, salam, penutup, dan tanda tangan diatur di `format_options`. `body_template` hanya berisi paragraf isi.
2. **Aman secara desain.** Template diurai menjadi pohon data, bukan dieksekusi. Nilai pengguna disisipkan setelah penguraian, jadi `{{ ... }}` yang diketik pengguna tidak pernah ditafsirkan.
3. **Renderer tidak meng-escape HTML.** Escape dikerjakan Blade saat menampilkan. Dengan begitu teks salinan tetap polos dan tidak ada escape ganda.

Keputusan ini dicatat di `docs/adr/0002-sintaks-template-surat.md`.

## Ringkasan jadwal

Urutan pengerjaan sedikit berbeda dari penomoran Rencana Sprint karena renderer membutuhkan definisi field dari builder. Total jam tetap 6.

| Urutan | Tugas | Jam | Hasil |
|---|---|---|---|
| 1 | S2-01 DateFormatter dan tes | 0,75 | Tanggal Indonesia |
| 2 | S2-02a Parser template | 1,0 | Sintaks template terurai jadi pohon |
| 3 | S2-03 FieldSchemaBuilder | 1,25 | Skema JSON menjadi form dan validasi |
| 4 | S2-02b LetterRenderer | 1,5 | Surat terstruktur dan teks salinan |
| 5 | S2-04 Seeder surat izin sakit | 1,0 | Satu surat lengkap di database |
| 6 | S2-05 Tes, kualitas, dan penutup | 0,5 | `composer check` hijau, CI hijau |

Total S2-02 = 1,0 + 1,5 = 2,5 jam sesuai rencana.

## Isi paket file

Struktur meniru proyek Laravel; salin menimpa proyek Anda.

```
app/Enums/FieldType.php
app/Services/Letter/DateFormatter.php
app/Services/Letter/TemplateParser.php
app/Services/Letter/Template/{TemplateNode,TextNode,VarNode,IfNode}.php
app/Services/Letter/Exceptions/{TemplateSyntaxException,InvalidFieldSchemaException}.php
app/Services/Letter/FieldDefinition.php
app/Services/Letter/FieldSchemaBuilder.php
app/Services/Letter/RenderedLetter.php
app/Services/Letter/LetterRenderer.php
database/seeders/Letters/{LetterDefinition,SuratIzinSakit}.php
database/seeders/LetterTypeSeeder.php
database/seeders/DatabaseSeeder.php               (menimpa versi hari 1)
resources/views/components/letter-document.blade.php
tests/Unit/{DateFormatter,TemplateParser,FieldSchemaBuilder,LetterRenderer}Test.php
tests/Feature/{LetterTypeSeeder,LetterDocumentComponent,HomeCatalogCount}Test.php
docs/adr/0002-sintaks-template-surat.md
```

**Status pengujian paket ini:** 62 kasus tes unit dijalankan di sandbox dengan PHP 8.3 memakai harness Pest minimal dan semuanya lulus (itu menemukan dan memperbaiki satu bug urai `{{else}}` sebelum paket dikemas). Tes Feature yang memakai database, Blade, dan Validator Laravel belum dijalankan karena butuh proyek Laravel utuh; jalankan di proyek Anda pada langkah 6.

---

## 1. S2-01 DateFormatter dan tes unit (0,75 jam)

### 1.1 Salin berkas (5 menit)

```bash
cp app/Services/Letter/DateFormatter.php  <proyek>/app/Services/Letter/   # buat folder dulu bila belum ada
cp tests/Unit/DateFormatterTest.php       <proyek>/tests/Unit/
```

### 1.2 Pahami keputusannya (15 menit)

| Keputusan | Alasan |
|---|---|
| Nama bulan dan hari ditulis sendiri di kelas | Tidak bergantung pada locale server atau ekstensi `intl`; hasil sama di laptop, CI, dan produksi |
| `parse()` mengembalikan `null` untuk tanggal kosong atau mustahil (`2026-02-30`) | Pratinjau langsung tidak boleh error saat pengguna masih mengisi |
| Format masukan ketat `Y-m-d` dengan uji pulang-pergi | Input `type="date"` HTML selalu mengirim `Y-m-d`; `2026-2-3` ditolak |
| `long()` dan `placeAndDate()` mengembalikan teks kosong, bukan melempar galat | Renderer bisa menampilkan penanda "[Label]" di pratinjau |

API: `long()` ("15 November 2026"), `longWithDay()` ("Rabu, 18 November 2026"), `placeAndDate()` ("Bandung, 18 November 2026"), `monthName()`, `parse()`.

### 1.3 Jalankan tes (10 menit)

```bash
vendor/bin/pest tests/Unit/DateFormatterTest.php
```

Coba merusak: ubah "Agustus" menjadi "Agustuss" di kelas, lihat tes gagal, lalu kembalikan. Ini memastikan tes benar-benar menjaga perilaku.

### 1.4 Commit (5 menit)

```bash
vendor/bin/pint && git add -A
git commit -m "feat: DateFormatter untuk tanggal Indonesia dengan tes unit"
```

**Cek selesai S2-01**
- [ ] 7 tes DateFormatter lulus
- [ ] Tidak ada ketergantungan pada locale server

---

## 2. S2-02a Parser template (1 jam)

### 2.1 Salin berkas (5 menit)

```bash
cp app/Services/Letter/TemplateParser.php        <proyek>/app/Services/Letter/
cp -r app/Services/Letter/Template               <proyek>/app/Services/Letter/
cp app/Services/Letter/Exceptions/TemplateSyntaxException.php <proyek>/app/Services/Letter/Exceptions/
cp tests/Unit/TemplateParserTest.php             <proyek>/tests/Unit/
```

### 2.2 Sintaks template (acuan untuk hari 4 dan 5)

| Sintaks | Arti |
|---|---|
| `{{ nama }}` | Sisipkan nilai field `nama` (spasi di dalam kurung bebas) |
| `{{#if nama}} ... {{/if}}` | Tampilkan bila field terisi (bukan kosong atau spasi saja) |
| `{{#if pilihan == "ya"}} ... {{/if}}` | Tampilkan bila nilai sama persis; juga `!=`, tanda kutip ganda atau tunggal |
| `{{#if a}} ... {{else}} ... {{/if}}` | Cabang alternatif |
| Blok `{{#if}}` bersarang | Didukung |
| Baris kosong | Paragraf baru |
| Satu baris baru | Lanjutan kalimat (menjadi spasi); boleh membungkus baris di seeder |

Yang **tidak** ada, dan sengaja: fungsi, ekspresi, include, perulangan, dan `{{ $variabel }}`. Semuanya melempar `TemplateSyntaxException` dengan pesan yang menunjuk bagian bermasalah.

Key field harus huruf kecil, angka, atau garis bawah, diawali huruf (`tanggal_izin`, bukan `TanggalIzin`).

### 2.3 Cara kerja singkat (20 menit)

1. `tokenize()` memotong template di setiap `{{ ... }}`, mengenali tiap tag, dan menolak `{{` atau `}}` yang menggantung.
2. `parseNodes()` membangun pohon secara rekursif: `TextNode`, `VarNode`, `IfNode` (dengan cabang `then` dan `else`).
3. `variables()` mengumpulkan semua key yang dipakai; dipakai untuk memeriksa template terhadap skema.

Catatan penting dari pengujian: tag `{{else}}` juga cocok dengan pola placeholder, jadi urutan pencocokan di `tokenize()` harus memeriksa `else`, `#if`, dan `/if` lebih dulu. Jangan ubah urutan itu.

### 2.4 Jalankan tes dan commit (15 menit)

```bash
vendor/bin/pest tests/Unit/TemplateParserTest.php
vendor/bin/pint && git add -A
git commit -m "feat: parser template surat tanpa eval (if, else, perbandingan)"
```

Tes `menolak sintaks yang tidak valid` memeriksa 11 bentuk salah, termasuk upaya memanggil fungsi (`{{ strtoupper(nama) }}`).

**Cek selesai S2-02a**
- [ ] 7 tes parser lulus (termasuk 11 kasus sintaks salah)
- [ ] Anda bisa menjelaskan mengapa template tidak bisa mengeksekusi kode

---

## 3. S2-03 FieldSchemaBuilder (1,25 jam)

### 3.1 Salin berkas (5 menit)

```bash
cp app/Enums/FieldType.php                        <proyek>/app/Enums/
cp app/Services/Letter/FieldDefinition.php        <proyek>/app/Services/Letter/
cp app/Services/Letter/FieldSchemaBuilder.php     <proyek>/app/Services/Letter/
cp app/Services/Letter/Exceptions/InvalidFieldSchemaException.php <proyek>/app/Services/Letter/Exceptions/
cp tests/Unit/FieldSchemaBuilderTest.php          <proyek>/tests/Unit/
```

### 3.2 Format `field_schema` (acuan untuk hari 3 dan 4)

```json
{ "fields": [
  { "key": "nama", "label": "Nama lengkap", "type": "text", "rules": "required|max:100",
    "placeholder": "Contoh: Rina Maharani", "help": "Sesuai KTP" },
  { "key": "tanggal_mulai", "label": "Mulai", "type": "date", "rules": "required", "default": "today" },
  { "key": "surat_dokter", "label": "Surat dokter", "type": "select", "rules": "required",
    "default": "tidak", "options": { "tidak": "Tidak ada", "ya": "Ada, dilampirkan" } }
]}
```

| Properti | Keterangan |
|---|---|
| `key` | Wajib; `[a-z][a-z0-9_]*`; tidak boleh kembar; `else` dicadangkan |
| `label` | Wajib; dipakai sebagai label form, nama atribut galat, dan penanda "[Label]" di pratinjau |
| `type` | `text`, `textarea`, `date`, `select` (enum `FieldType`) |
| `rules` | Teks `"a\|b"` atau daftar; opsional |
| `default` | Nilai awal; khusus tanggal, `"today"` berarti hari ini |
| `options` | Wajib untuk `select`: peta `nilai => label`; nilai hanya huruf, angka, `_`, `-` |
| `help`, `placeholder` | Opsional, untuk tampilan form |

### 3.3 Aturan validasi yang dihasilkan (20 menit)

Urutan selalu: `required` atau `nullable` → aturan bawaan tipe → aturan dari skema.

| Tipe | Aturan bawaan |
|---|---|
| text | `string`, dan `max:255` bila skema tidak menentukan `max` |
| textarea | `string`, dan `max:2000` bila tidak menentukan `max` |
| date | `date_format:Y-m-d` |
| select | `in:nilai1,nilai2` (dari `options`) |

Contoh: `"rules": "required|max:100"` pada tipe text menjadi `['required', 'string', 'max:100']`.

Dua hal yang membuat builder siap dipakai Livewire di hari 3:

- `rules($schema, 'data')` menghasilkan kunci `data.nama`, cocok untuk properti `public array $data`.
- Aturan yang merujuk field lain (`after_or_equal:tanggal_mulai`) otomatis diberi awalan menjadi `after_or_equal:data.tanggal_mulai`. Tanpa ini validasi tanggal akhir diam-diam tidak bekerja.

Metode lain: `fields()` (definisi form), `attributes()` (label untuk pesan galat), `defaults()` (nilai awal; menerima tanggal acuan agar bisa diuji).

### 3.4 Jalankan tes dan commit (25 menit)

```bash
vendor/bin/pest tests/Unit/FieldSchemaBuilderTest.php
vendor/bin/pint && git add -A
git commit -m "feat: FieldSchemaBuilder untuk form, aturan validasi, dan nilai awal"
```

Coba juga di tinker dengan skema Anda sendiri:

```bash
php artisan tinker
>>> app(App\Services\Letter\FieldSchemaBuilder::class)->rules(['fields'=>[['key'=>'x','label'=>'X','type'=>'text']]])
```

Pesan galat untuk skema rusak berbahasa Indonesia dan menyebut field mana yang bermasalah; itu akan dipakai admin di Rilis 3.

**Cek selesai S2-03**
- [ ] 7 tes builder lulus, termasuk 12 skema rusak yang ditolak
- [ ] Anda paham mengapa `rules()` memberi awalan pada rujukan antarfield

---

## 4. S2-02b LetterRenderer (1,5 jam)

### 4.1 Salin berkas (5 menit)

```bash
cp app/Services/Letter/RenderedLetter.php   <proyek>/app/Services/Letter/
cp app/Services/Letter/LetterRenderer.php   <proyek>/app/Services/Letter/
cp tests/Unit/LetterRendererTest.php        <proyek>/tests/Unit/
```

### 4.2 `format_options` (acuan untuk hari 4)

Semua kunci opsional; yang tidak diisi memakai nilai bawaan.

| Kunci | Bawaan | Fungsi |
|---|---|---|
| `show_nomor`, `show_lampiran`, `show_perihal` | `false` | Aktifkan baris Nomor, Lampiran, Hal |
| `nomor`, `lampiran`, `perihal` | `{{ nomor }}`, dst. | Template isi barisnya |
| `recipient` | `[]` | Daftar baris alamat tujuan, mis. `["Yth. {{ jabatan }}", "di tempat"]`; baris yang kosong dibuang |
| `salutation` | `Dengan hormat,` | Salam pembuka |
| `closing` | `Hormat saya,` | Salam penutup |
| `signer` | `{{ nama }}` | Nama penanda tangan |
| `place_key`, `date_key` | `kota`, `tanggal_surat` | Field tempat dan tanggal surat |
| `has_letterhead`, `letterhead_default` | | Disiapkan untuk Rilis 2, belum dibaca renderer |

### 4.3 Perilaku yang perlu dipahami (30 menit)

| Perilaku | Penjelasan |
|---|---|
| Nilai bertipe | Field `date` tampil "15 November 2026"; field `select` tampil labelnya, tetapi `{{#if pilihan == "ya"}}` membandingkan nilainya |
| Mode pratinjau | `render(..., preview: true)` menampilkan field wajib yang kosong sebagai `[Nama lengkap]`. Mode unduh (`false`) menampilkannya kosong, karena validasi sudah menjamin terisi |
| Kondisi memakai nilai mentah | Penanda "[Label]" tidak membuat blok `{{#if}}` muncul |
| Pembersihan | Karakter kontrol dibuang, spasi dirapikan; textarea mempertahankan baris baru |
| Data tidak valid | Tanggal mustahil dan pilihan di luar daftar dianggap kosong |
| Placeholder tidak dikenal | Dirender kosong; gunakan `undefinedKeys()` untuk mendeteksinya sebelum surat tayang |
| Teks tidak di-escape | Hasilnya aman karena tampilan memakai Blade `{{ }}` (diuji di langkah 6) |

`undefinedKeys($schema, $body, $formatOptions)` memeriksa `body_template`, semua template di `format_options`, serta field tempat dan tanggal. Seeder memakainya untuk menggagalkan seeding bila ada kunci yang tidak terdefinisi (aturan UC-17).

### 4.4 Output untuk tombol Salin

`RenderedLetter::toText()` menghasilkan teks polos, siap dipakai tombol Salin (S3-03, UC-07):

```
Bandung, 18 November 2026

Hal: Izin sakit

Yth. Bapak/Ibu Wali Kelas VII-B
SMP Negeri 1 Bandung
di tempat

Dengan hormat,

Saya yang bertanda tangan di bawah ini, ...
```

### 4.5 Jalankan tes dan commit (25 menit)

```bash
vendor/bin/pest tests/Unit/LetterRendererTest.php
vendor/bin/pint && git add -A
git commit -m "feat: LetterRenderer dengan struktur surat baku dan teks salinan"
```

Tiga tes yang paling bernilai sebagai bukti portofolio: `tidak menafsirkan ulang sintaks template yang diketik pengguna`, `membuang karakter kontrol`, dan `tidak meng-escape HTML karena escape dilakukan oleh Blade`.

**Cek selesai S2-02b**
- [ ] 20 tes renderer lulus
- [ ] Anda bisa menunjukkan di tes bahwa injeksi `{{ ... }}` oleh pengguna tidak dieksekusi

---

## 5. S2-04 Seeder surat izin sakit (1 jam)

### 5.1 Salin berkas (5 menit)

```bash
cp database/seeders/Letters/*.php        <proyek>/database/seeders/Letters/
cp database/seeders/LetterTypeSeeder.php <proyek>/database/seeders/
cp database/seeders/DatabaseSeeder.php   <proyek>/database/seeders/
cp resources/views/components/letter-document.blade.php <proyek>/resources/views/components/
```

### 5.2 Pola satu kelas per surat (15 menit)

`SuratIzinSakit` mengimplementasikan `LetterDefinition` dengan dua metode statis:

- `definition()` memuat semua kolom `letter_types`, ditambah `category` (slug kategori) dan `faqs` (diisi di hari 5).
- `sample()` memuat data contoh yang lolos validasi. Data ini dipakai tes sekarang, tes PDF di hari 4, dan sprint review hari 7 ("10 surat menghasilkan PDF valid dengan data contoh").

`LetterTypeSeeder::DEFINITIONS` adalah daftar kelas yang diseed. Di hari 4 Anda menyalin satu kelas untuk tiap surat dan menambahkannya ke daftar itu, tanpa menyentuh kode lain. Seeder memakai `updateOrCreate` berdasarkan slug, jadi aman dijalankan berulang, dan menolak surat yang templatenya memakai kunci tidak terdefinisi.

Isi surat izin sakit: 10 field (kota, tanggal surat, tujuan, instansi, nama, identitas, keluhan, tanggal mulai dan selesai, surat dokter), tiga paragraf, dan format opsi dengan baris "Hal: Izin sakit". Teks sepenuhnya dari template, termasuk kalimat bersyarat untuk tanggal akhir dan lampiran surat dokter.

### 5.3 Jalankan seeder dan lihat hasilnya (20 menit)

```bash
php artisan migrate:fresh --seed
php artisan tinker
```

```php
>>> $t = App\Models\LetterType::first();
>>> $s = Database\Seeders\Letters\SuratIzinSakit::sample();
>>> echo app(App\Services\Letter\LetterRenderer::class)->renderFor($t, $s)->toText();
```

Keluarannya harus berupa surat lengkap seperti contoh di 4.4. Lalu coba mode pratinjau dengan data kosong:

```php
>>> echo app(App\Services\Letter\LetterRenderer::class)->renderFor($t, [], preview: true)->toText();
```

Anda akan melihat `[Kota tempat surat dibuat]`, `[Nama lengkap]`, dan seterusnya, yaitu persis yang akan dilihat pengunjung sebelum mengetik di hari 3.

### 5.4 Komponen tampilan (10 menit)

`<x-letter-document :letter="$letter" />` menampilkan `RenderedLetter` sebagai HTML. Dipakai pratinjau di hari 3 (dibungkus kartu `.paper`) dan bisa dipakai ulang template PDF di hari 4. Markup sengaja sederhana (tabel dan paragraf, tanpa flex atau grid) agar DomPDF bisa merendernya.

### 5.5 Periksa tata bahasa (10 menit)

Baca surat hasil render dengan teliti terhadap pedoman surat resmi (PRD 15): salam, penulisan "di tempat", "Yth.", dan kalimat penutup. Catat temuan untuk tinjauan formal di S7-03. Contoh yang perlu dipastikan: penulisan "di tempat" (huruf kecil di sini) dan apakah Anda ingin menambahkan variasi sapaan "Bapak/Ibu".

**Cek selesai S2-04**
- [ ] `migrate:fresh --seed` berhasil
- [ ] Surat izin sakit tampil di database, terbit, di kategori Surat Izin
- [ ] Beranda menampilkan "1 surat" pada kategori Surat Izin

### Prompt vibecoding untuk hari 4 (latih sekarang dengan satu surat)

> Konteks: proyek Laravel 13. Saya punya kelas definisi surat `SuratIzinSakit` (lampirkan isi berkas) yang mengimplementasikan `LetterDefinition`. Tugas: buat kelas `SuratIzinSekolah` dengan pola yang sama untuk surat izin tidak masuk sekolah yang ditulis orang tua/wali untuk anaknya. Aturan: hanya sintaks template `{{ key }}`, `{{#if key}}`, `{{#if key == "nilai"}}`, `{{else}}`, `{{/if}}`; semua key di template harus ada di `field_schema`; tipe field hanya text, textarea, date, select; bahasa Indonesia baku sesuai PUEBI; sertakan `sample()` yang lolos validasi. Keluarkan hanya isi berkas PHP.

Setelah AI menghasilkan, jalankan `vendor/bin/pest tests/Feature/LetterTypeSeederTest.php`: tes kontrak akan otomatis memeriksa surat baru (placeholder, validasi data contoh, tidak ada `{{` tersisa).

---

## 6. S2-05 Tes, kualitas, dan penutup (0,5 jam)

### 6.1 Salin tes Feature (5 menit)

```bash
cp tests/Feature/LetterTypeSeederTest.php tests/Feature/LetterDocumentComponentTest.php tests/Feature/HomeCatalogCountTest.php <proyek>/tests/Feature/
cp docs/adr/0002-sintaks-template-surat.md <proyek>/docs/adr/
```

### 6.2 Jalankan semuanya (10 menit)

```bash
composer check          # Pint, Larastan, seluruh tes
```

Yang diuji tes Feature:

| Tes | Membuktikan |
|---|---|
| `LetterTypeSeederTest` | Surat terseed benar; seeding idempoten; setiap definisi memenuhi kontrak (tanpa kunci hilang, data contoh lolos validasi Laravel, tidak ada `{{` tersisa); isian salah ditolak; render dari model |
| `LetterDocumentComponentTest` | Komponen Blade meng-escape `<script>` dan `<img onerror>` dari isian pengguna |
| `HomeCatalogCountTest` | Beranda hari 1 menampilkan "1 surat" setelah seeding |

Jumlah tes sampai hari ini: 62 kasus tes unit (hari 2, termasuk kasus dataset) ditambah tes hari 1 dan tes Feature di atas.

### 6.3 Perbaiki temuan Larastan (10 menit)

Larastan level 5 mungkin mengeluhkan generics atau tipe array. Perbaiki dengan anotasi `@param`/`@return`, bukan dengan menurunkan level. Bila ada temuan yang tidak masuk akal, catat di ADR 0001 sebagai pengecualian terbatas.

### 6.4 Penutup hari (5 menit)

```bash
git add -A && git commit -m "feat: seeder surat izin sakit dan tes kontrak template"
git push
```

- [ ] CI hijau
- [ ] Semua tes lulus, Pint dan Larastan bersih
- [ ] Definition of Done: lolos Pint, Larastan, tes di CI; teks Indonesia baku; tidak ada data isian pengguna yang disimpan (renderer murni, tidak menyentuh disk atau database)
- [ ] Catat realisasi jam per tugas untuk retrospektif hari 7

---

## Bila waktu mepet

Hari 2 tidak punya cadangan terjadwal. Urutan pemangkasan:

1. Tunda `LetterDocumentComponentTest` dan `HomeCatalogCountTest` ke awal hari 3.
2. Lewati `longWithDay()` dan `monthName()` (tidak dipakai surat MVP); tinggalkan di kelas, abaikan tesnya.
3. Lewati langkah 5.4 (komponen tampilan) dan kerjakan di S3-02.

Jangan dipangkas: penolakan template dengan key tidak terdefinisi, dan tes injeksi template. Keduanya jadi pengaman untuk 9 surat yang akan diseed di hari 4.

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| `Class "App\Services\Letter\..." not found` | Folder atau namespace salah; jalankan `composer dump-autoload` |
| `TemplateSyntaxException: Sintaks template tidak dikenali` | Key berhuruf besar, memakai `$`, atau memanggil fungsi; perbaiki template |
| Blok `{{#if}}` tidak pernah tampil | Key salah ketik (placeholder tidak dikenal dianggap kosong); jalankan `undefinedKeys()` |
| `after_or_equal` tidak bekerja di form | Pakai `rules($schema, 'data')`, bukan `rules($schema)`, agar rujukan antarfield diberi awalan |
| `InvalidFieldSchemaException` saat seeding | Baca pesannya; biasanya `select` tanpa `options`, key kembar, atau nilai pilihan memuat koma |
| Seeder: "placeholder tidak ada di skema" | Tambahkan field itu ke `field_schema`, atau perbaiki salah ketik di template |
| Tes tanggal gagal di akhir pekan | Pastikan tidak ada tes yang memakai `new DateTime('today')` tanpa tanggal acuan; gunakan parameter `$today` |
| Larastan: "Call to an undefined static method" pada seeder | Pastikan kelas definisi mengimplementasikan `LetterDefinition` |
| Spasi ganda atau spasi sebelum tanda baca di hasil | Periksa spasi di sekitar `{{#if}}` pada template; `{{#if x}}, {{ x }}{{/if}}` menaruh koma di dalam blok |

## Persiapan hari 3

- Formulir dinamis (`LetterGenerator`) memakai `FieldSchemaBuilder::fields()` untuk menampilkan form, `rules($schema, 'data')` dan `attributes()` untuk validasi, serta `defaults()` untuk nilai awal.
- Pratinjau memakai `renderFor($type, $this->data, preview: true)` dan komponen `<x-letter-document>` di dalam kartu `.paper`.
- Pesan galat berbahasa Indonesia belum ada: Laravel hanya menyertakan pesan Inggris. Siapkan `lang/id/validation.php` di S3-01.
- Tombol Salin memakai `->toText()`.
