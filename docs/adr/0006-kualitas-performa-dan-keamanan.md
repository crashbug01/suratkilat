# ADR 0006: Kualitas, performa, dan keamanan (hari 6)

- Status: diterima
- Tanggal: (isi tanggal hari 6)

## Konteks
Rencana Sprint hari 6 menuntut uji responsif dan aksesibilitas, cache dan performa, header keamanan (CSP, HSTS),
CSRF, sanitasi output, pembatasan laju, serta tes fitur dan E2E. Tiga fakta teknis membentuk keputusan:

- Halaman surat memuat token CSRF per sesi (form PDF dan skrip Livewire). Cache halaman penuh akan membagikan token
  itu ke pengunjung lain.
- Alpine build standar mengompilasi ekspresi dengan `new Function`, sehingga CSP ketat memerlukan `'unsafe-eval'`
  atau build Alpine yang aman-CSP (`livewire.csp_safe`, yang membatasi bentuk ekspresi).
- Google mendukung AdSense hanya dengan CSP strict berbasis nonce (`'strict-dynamic'`), bukan daftar domain, dan nonce
  harus ada di setiap tag skrip. Nonce per permintaan tidak cocok dengan HTML yang di-cache.

## Keputusan
1. **Cache dua tingkat.** Halaman publik bebas token (beranda, kategori, statis) di-cache penuh oleh `CachePublicPage`
   dengan pemeriksaan isi sebagai pengaman (menolak halaman yang memuat `name="_token"`, `wire:id=`, atau `data-csrf=`).
   Halaman surat tidak pernah di-cache penuh; yang di-cache adalah potongannya (hasil Markdown panduan, kategori di footer,
   sitemap) lewat `PageCache`. Semua kunci memuat "versi" global; perubahan model, seeder, atau `pages:flush`
   mengganti versi sehingga tidak perlu melacak kunci satu per satu.
2. **CSP dua tingkat, mulai Report-Only.** `CspPolicy` menghasilkan kebijakan tanpa nonce dan tanpa `'unsafe-inline'`
   untuk skrip. `'unsafe-eval'` hanya untuk halaman surat (ditandai controller) selama `csp_safe` belum aktif.
   Mode bawaan produksi `report-only`; pelanggaran dicatat lewat `POST /csp-report`. Beralih ke `enforce` setelah masa
   pengamatan bersih. Bila AdSense dikonfigurasi, kebijakan tetap Report-Only karena tidak dapat di-enforce dengan
   daftar domain; CSP berbasis nonce untuk iklan adalah pekerjaan Sprint 2.
3. **Logika Alpine tetap di templat.** Memindahkannya ke `Alpine.data` untuk `csp_safe` ditunda ke Sprint 2 karena
   tidak dapat diverifikasi di browser pada hari ini; risikonya lebih besar daripada manfaatnya saat Report-Only.
4. **Header lain dikirim aplikasi**, bukan Nginx: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
   `Permissions-Policy`, dan HSTS (hanya produksi dan HTTPS, `max-age` kecil di awal, tanpa `preload`).
5. **Pembatas laju** untuk tiga permukaan: unduhan PDF (hari 4), endpoint pembaruan Livewire (300 per menit per IP),
   dan laporan CSP (30 per menit).
6. **Aksesibilitas ditegakkan otomatis di tiga lapis:** `HtmlAudit` (struktur HTML statis, di tes fitur), tes kontras
   tema langsung dari `app.css` (di `node --test`), dan axe di browser (E2E). Pola tab ARIA diganti tombol pengalih
   `aria-pressed` karena role `tab` menuntut navigasi panah yang tidak diimplementasikan.
7. **Atribut form diturunkan dari skema**: `maxlength`, `inputmode`, dan `autocomplete` (WCAG 1.3.5, hanya untuk data
   milik pengisi sendiri).
8. **JavaScript inline dihapus** (`onclick` diganti `data-action`), agar CSP tidak perlu mengizinkan skrip inline.
9. **Anggaran performa sebagai tes**: batas jumlah query per halaman dan ukuran HTML.

## Konsekuensi
- Cache penuh dimatikan bawaan (aktifkan `PAGE_CACHE=true` di produksi). Pembaruan massal ($query->update) tidak
  memicu event model; jalankan `php artisan pages:flush`.
- Halaman surat tetap dirender per permintaan; biayanya kecil (sekitar sepuluh query, tanpa konversi Markdown ulang).
- Hingga `csp_safe` dan nonce diterapkan, CSP di halaman surat lebih longgar daripada di halaman lain.
- Spesifikasi E2E dan Lighthouse ditulis tanpa dapat dijalankan di lingkungan penyusunan; hasil pertamanya di mesin Anda
  adalah bagian dari pekerjaan S6-05.
