# ADR 0003: Formulir dinamis dengan Livewire dan tampilan galat berbasis "disentuh"

- Status: diterima
- Tanggal: (isi tanggal hari 3)

## Konteks
Formulir surat dibangun dari `field_schema` (ADR 0002) dan harus: menampilkan pratinjau langsung,
memberi galat validasi yang jelas, nyaman di HP, dan tidak menyimpan isian di server (PRD 9).

## Keputusan
1. Satu komponen Livewire `LetterGenerator` menampung seluruh isian di properti `data`.
   Tidak ada penyimpanan ke database atau disk; state hanya ada di halaman dan permintaan.
2. Aturan validasi, nama atribut, dan nilai awal berasal dari `FieldSchemaBuilder`, bukan ditulis
   per surat. Menambah surat tidak menyentuh komponen.
3. Galat hanya ditampilkan untuk field yang sudah disentuh (`touched`). Seluruh field tetap
   divalidasi ulang di tiap perubahan agar galat lintas-field (tanggal selesai vs mulai) selalu mutakhir.
   Tombol Salin pada isian belum lengkap memanggil `showMissing()` untuk menampilkan semua galat.
4. Teks salinan final dibawa di atribut `data-text` tombol Salin, sehingga penyalinan terjadi
   sinkron saat klik (aman untuk batasan gestur pengguna di Safari) dan tidak menunggu server.
5. Halaman surat dirender controller biasa dan menyisipkan `<livewire:letter-generator>`;
   bukan komponen halaman penuh, supaya SEO, layout, dan caching halaman tetap di Blade.
6. `Route::bind('letterType')` hanya mengembalikan surat terbit: surat draf dan slug tak dikenal
   menghasilkan 404. Rute slug dinamis didaftarkan paling akhir.
7. Pesan validasi berbahasa Indonesia disimpan di `lang/id/validation.php` (subset yang dipakai skema).

## Konsekuensi
- Setiap perubahan field (dengan debounce 400 ms untuk teks) menjadi satu permintaan ke server;
  endpoint Livewire perlu rate limiting dan batas ukuran di hari 6.
- Alpine dipakai untuk tab dan salin. Bila nanti memakai CSP ketat, ekspresi inline Alpine
  harus ditinjau (lihat catatan hari 6 di panduan).
- Tombol Unduh PDF (hari 4) memakai syarat `isComplete` yang sama dengan tombol Salin.
