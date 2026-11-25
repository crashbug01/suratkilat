# ADR 0004: Ekspor PDF dengan DomPDF lewat form POST

- Status: diterima
- Tanggal: (isi tanggal hari 4)

## Konteks
FR-05 meminta PDF A4 dengan margin dan font standar. PRD 10.1 memilih `barryvdh/laravel-dompdf` untuk MVP
(ringan, mudah di hosting biasa) dengan opsi pindah ke Chromium bila presisi kurang. Unduhan harus
memvalidasi ulang di server, dibatasi lajunya, dan tidak menyimpan isian (UC-06, PRD 12).

## Keputusan
1. PDF dibuat dari `RenderedLetter` yang sama dengan pratinjau, lewat template Blade khusus
   `pdf/letter.blade.php` (HTML dan CSS 2.1 sederhana: tabel dan paragraf, tanpa flex/grid).
2. Font inti "Times" (setara Times New Roman) sebagai bawaan. Bila isi surat memuat karakter di luar
   Windows-1252, dipakai "DejaVu Serif" (ikut terpasang bersama DomPDF) agar tidak muncul tanda tanya.
   Pemilihan dilakukan `PdfFontSelector` dan diuji tanpa framework.
3. Unduhan memakai form POST biasa ke `POST /{letterType}/pdf`, bukan aksi Livewire. Kontrol formulir
   memiliki atribut `name="data[key]"` sehingga nilai terkini ikut terkirim walau belum tersinkron ke Livewire.
4. Endpoint memvalidasi ulang dengan aturan dari `FieldSchemaBuilder`, hanya meneruskan kunci yang ada di
   skema, membatasi 10 permintaan per menit dan 60 per jam per IP, dan membuat PDF di memori.
   Respons berupa `Content-Disposition: attachment`, `Cache-Control: no-store, private`, `nosniff`.
   Nama berkas = slug surat (tidak memuat data pengguna).
5. Validasi gagal atau PDF gagal dibuat: redirect ke halaman surat dengan `old('data')`; komponen
   memulihkan isian dan menampilkan galat atau pesan umum. Galat tercatat lewat `report()`.
6. `isRemoteEnabled` dan `isPhpEnabled` dimatikan; seluruh isian di-escape Blade.
7. Struktur surat diperluas agar surat kuasa, pernyataan, dan keterangan dapat dirender: judul,
   tanggal di bawah, penanda tangan kedua, penutup bertemplate, baris baru paksa (`\` di akhir baris),
   dan daftar "Label: nilai" yang tampil sebagai tabel.
8. Paragraf terakhir dan blok tanda tangan ditahan sepaket (`page-break-inside: avoid`) agar tanda tangan
   tidak pernah sendirian di halaman baru.

## Konsekuensi
- Pembuatan PDF memakai CPU server pada setiap unduhan; pembatasan laju melindunginya. Ukur waktu di hari 6.
- Rate limit memakai IP pengunjung; di belakang Cloudflare/proxy perlu konfigurasi trusted proxies.
- Pelacak galat (mis. Sentry) tidak boleh merekam isi `data`; atur penyaringan sebelum monitoring aktif.
- Bila presisi DomPDF tidak cukup (font khusus, kop berlogo di Rilis 2), pindah ke `spatie/laravel-pdf`
  (Chromium) cukup dengan mengganti `PdfExporter`; `RenderedLetter` dan endpoint tidak berubah.
