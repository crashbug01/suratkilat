# ADR 0005: SEO, konten halaman, persetujuan cookie, dan iklan

- Status: diterima
- Tanggal: (isi tanggal hari 5)

## Konteks
FR-07, FR-08, FR-09 dan PRD 11 menuntut halaman SEO yang berkualitas, sitemap, halaman statis, banner cookie, dan slot
AdSense yang tidak mengganggu. Dua fakta eksternal memengaruhi keputusan dan diverifikasi pada hari 5:

- Rich result FAQ Google dihentikan pada 7 Mei 2026 (HowTo sejak 2023). BreadcrumbList masih aktif.
- Untuk menayangkan iklan AdSense kepada pengguna di EEA, Inggris, dan Swiss, Google mewajibkan CMP bersertifikat
  yang terintegrasi dengan IAB TCF. Banner sederhana tidak memenuhi syarat itu.

## Keputusan
1. Data terstruktur dibuat oleh `JsonLd` (murni, diuji): BreadcrumbList di semua halaman bersarang, WebApplication dan
   FAQPage di halaman surat, WebSite di beranda. FAQPage tetap dipasang (murah, membantu pemahaman mesin) tetapi tidak
   diharapkan mengubah tampilan hasil pencarian. HowTo tidak dipasang. Semua keluaran di-encode dengan flag HEX agar
   isi FAQ tidak dapat menutup tag script.
2. Sitemap dan robots.txt dihasilkan dinamis (`SitemapBuilder`, `RobotsTxt`, tanpa paket tambahan). Sitemap hanya memuat
   halaman yang benar-benar publik dan mengisi `lastmod` hanya bila akurat. robots.txt menutup seluruh situs di luar
   produksi agar staging tidak terindeks.
3. Konten panduan dan FAQ disimpan sebagai berkas PHP di `database/content/letters/{slug}.php`, dimuat seeder ke
   `guide_content` dan `faqs`. Berkas lebih mudah ditinjau dan diberi versi daripada teks panjang di dalam kelas surat.
   Tes kualitas (struktur, panjang minimum, keunikan, tautan internal valid, penafian hukum) menjaganya.
4. Contoh surat di halaman dirender dari `format_options['example']` (data fiktif) dengan renderer yang sama,
   sehingga selalu konsisten dengan pratinjau dan PDF dan tidak ada teks contoh ganda yang harus dirawat.
5. Persetujuan cookie ditangani JavaScript tanpa framework (`consent.js`, logika murni diuji dengan `node --test`).
   Iklan dan analitik tidak dimuat sebelum "Terima"; "Tolak" berarti tidak ada skrip pihak ketiga sama sekali.
   Pilihan disimpan di `localStorage` selama 180 hari.
6. Iklan tidak ditayangkan kepada pengunjung dari EEA, Inggris, dan Swiss, atau yang negaranya tidak diketahui
   (`AdPolicy`). Keputusan diambil lewat endpoint `GET /ads/eligibility` (tanpa cache) yang membaca `CF-IPCountry`,
   sehingga halaman surat tetap bisa di-cache penuh.
7. Slot iklan hanya di sela konten (di bawah alat), dengan tinggi minimal dicadangkan; tidak pernah di formulir,
   pratinjau, atau PDF. Tidak dirender sama sekali bila `ADSENSE_CLIENT` kosong.
8. Seluruh pengaturan situs (kontak, pemilik, ID iklan dan analitik, masa simpan log) ada di `config/site.php`.
9. axios dan `bootstrap.js` bawaan Laravel dihapus; satu-satunya JavaScript milik situs adalah `consent.js`.

## Konsekuensi
- Pernyataan di Kebijakan Privasi (tidak menyimpan isian, masa simpan log, HTTPS, Cloudflare, layanan Google)
  adalah komitmen yang harus benar secara teknis di produksi; ada daftar periksanya di panduan hari 5 dan 7.
- Iklan ke pengunjung EEA/Inggris/Swiss baru mungkin setelah memasang CMP bersertifikat Google (Sprint berikutnya
  bila diperlukan). Eligibilitas bergantung pada header `CF-IPCountry`; tanpa Cloudflare, iklan tidak tampil.
- Sitemap dihasilkan per permintaan; cache dan invalidasi dikerjakan di hari 6.
- Konten ditulis berbantuan AI dan wajib ditinjau manusia; status peninjauan dicatat di retrospektif.
