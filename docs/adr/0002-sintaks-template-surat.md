# ADR 0002: Sintaks template surat dan pemisahan struktur dari isi

- Status: diterima
- Tanggal: (isi tanggal hari 2)

## Konteks
PRD 10.2 mewajibkan template berbasis definisi: menambah surat baru cukup menambah data,
dan template dirender oleh renderer khusus yang aman, bukan `eval`. Pratinjau, PDF, dan DOCX
harus memakai hasil render yang sama.

## Keputusan
1. Sintaks template hanya empat bentuk: `{{ kunci }}`, `{{#if kunci}}`,
   `{{#if kunci == "nilai"}}` (juga `!=`), `{{else}}`, dan `{{/if}}`.
2. Template diurai menjadi pohon data (`TemplateParser`), lalu ditafsirkan oleh `LetterRenderer`.
   Tidak ada pemanggilan fungsi, include, atau ekspresi bebas.
3. Nilai pengguna disisipkan setelah template diurai, sehingga sintaks `{{ ... }}` yang diketik
   pengguna tidak pernah ditafsirkan.
4. Renderer menghasilkan `RenderedLetter` (data terstruktur, teks tidak di-escape). Escape dilakukan
   di lapisan tampilan (Blade), supaya tidak terjadi escape ganda dan teks salinan tetap polos.
5. Struktur baku surat (tempat-tanggal, nomor, lampiran, hal, tujuan, salam, penutup, penanda
   tangan) diatur lewat `letter_types.format_options`; hanya paragraf isi yang ada di `body_template`.
6. Format tanggal Indonesia ditulis sendiri (`DateFormatter`), tidak bergantung pada locale server.
7. `else` dicadangkan dan tidak boleh menjadi key field.

## Konsekuensi
- Menambah surat = menambah satu kelas definisi dan satu entri di `LetterTypeSeeder::DEFINITIONS`.
- Seeder gagal bila template memakai kunci yang tidak ada di skema (sejalan dengan UC-17).
- Rilis 2 (DOCX, kop surat) cukup menambah pembaca baru untuk `RenderedLetter`.
- Template yang butuh logika di luar if/else/perbandingan harus menambah fitur renderer lebih dulu.
