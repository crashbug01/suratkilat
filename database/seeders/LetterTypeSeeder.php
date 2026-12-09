<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LetterCategory;
use App\Models\LetterType;
use App\Services\Letter\LetterRenderer;
use App\Services\Performance\PageCache;
use Database\Seeders\Letters\LetterDefinition;
use Database\Seeders\Letters\SuratIzinKerja;
use Database\Seeders\Letters\SuratIzinSakit;
use Database\Seeders\Letters\SuratIzinSekolah;
use Database\Seeders\Letters\SuratKeteranganDomisili;
use Database\Seeders\Letters\SuratKuasa;
use Database\Seeders\Letters\SuratLamaranKerja;
use Database\Seeders\Letters\SuratPengajuanMagang;
use Database\Seeders\Letters\SuratPengunduranDiri;
use Database\Seeders\Letters\SuratPermohonanCuti;
use Database\Seeders\Letters\SuratPernyataan;
use Illuminate\Database\Seeder;
use RuntimeException;

class LetterTypeSeeder extends Seeder
{
    /**
     * Daftar definisi surat MVP (PRD bagian 7). Tiap kelas mengimplementasikan LetterDefinition.
     * Sprint 2: tambahkan kelas baru di sini untuk menambah surat.
     *
     * @var list<class-string<LetterDefinition>>
     */
    public const DEFINITIONS = [
        SuratIzinSekolah::class,
        SuratIzinKerja::class,
        SuratIzinSakit::class,
        SuratLamaranKerja::class,
        SuratPengunduranDiri::class,
        SuratKuasa::class,
        SuratPernyataan::class,
        SuratKeteranganDomisili::class,
        SuratPermohonanCuti::class,
        SuratPengajuanMagang::class,
    ];

    public function run(LetterRenderer $renderer, PageCache $cache): void
    {
        foreach (self::DEFINITIONS as $class) {
            /** @var array<string, mixed> $definition */
            $definition = $class::definition();

            // Gagalkan seeding bila template memakai placeholder yang tidak ada di skema.
            $undefined = $renderer->undefinedKeys(
                $definition['field_schema'],
                $definition['body_template'],
                $definition['format_options'],
            );
            if ($undefined !== []) {
                throw new RuntimeException("{$definition['slug']}: placeholder tidak ada di skema: ".implode(', ', $undefined));
            }

            $category = LetterCategory::where('slug', $definition['category'])->firstOrFail();
            $faqs = $definition['faqs'] ?? [];
            unset($definition['category'], $definition['faqs']);

            // Panduan dan FAQ ditulis di database/content/letters/{slug}.php agar mudah ditinjau dan diedit.
            $content = $this->content($definition['slug']);
            if ($content !== null) {
                $definition['guide_content'] = $content['guide'];
                $faqs = $content['faqs'];
            }

            // Data contoh disimpan di format_options['example'] untuk bagian "Contoh surat" di halaman
            // (diabaikan renderer). Seluruhnya data fiktif.
            $definition['format_options']['example'] = $class::sample();

            $type = LetterType::updateOrCreate(
                ['slug' => $definition['slug']],
                $definition + ['category_id' => $category->id],
            );

            $type->faqs()->delete();
            foreach (array_values($faqs) as $index => $faq) {
                $type->faqs()->create($faq + ['sort_order' => $index + 1]);
            }
        }

        // Konten berubah: kosongkan cache halaman, sitemap, footer, dan panduan.
        $cache->flush();
    }

    /**
     * @return array{guide: string, faqs: list<array{question: string, answer: string}>}|null
     */
    private function content(string $slug): ?array
    {
        $path = database_path('content/letters/'.$slug.'.php');

        return is_file($path) ? require $path : null;
    }
}
