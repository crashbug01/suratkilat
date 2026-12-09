<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterType;
use App\Services\Letter\LetterRenderer;
use App\Services\Letter\RenderedLetter;
use App\Services\Performance\PageCache;
use App\Services\Seo\JsonLd;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LetterTypeController extends Controller
{
    public function __invoke(Request $request, LetterType $letterType, JsonLd $jsonLd, LetterRenderer $renderer, PageCache $cache): View
    {
        // Halaman ini memuat komponen Livewire (build Alpine standar): CSP perlu 'unsafe-eval' khusus di sini.
        $request->attributes->set('csp.livewire', true);

        $letterType->load(['category', 'faqs']);

        $url = route('letter.show', $letterType);

        $structuredData = [
            $jsonLd->breadcrumbs([
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => $letterType->category->name, 'url' => route('category.show', $letterType->category)],
                ['name' => $letterType->title],
            ]),
            $jsonLd->webApplication($letterType->title, $url, $letterType->meta_description ?: $letterType->title),
        ];

        if ($letterType->faqs->isNotEmpty()) {
            $structuredData[] = $jsonLd->faqPage(
                $letterType->faqs->map(fn ($faq) => ['question' => $faq->question, 'answer' => $faq->answer])->all(),
            );
        }

        return view('letters.show', [
            'letterType' => $letterType,
            'structuredData' => $structuredData,
            'guideHtml' => $this->guideHtml($letterType, $cache),
            'exampleLetter' => $this->exampleLetter($letterType, $renderer),
            'relatedLetters' => $letterType->relatedLetters(),
        ]);
    }

    /**
     * Panduan Markdown menjadi HTML aman (HTML mentah dibuang, tautan berbahaya ditolak).
     * Hasilnya di-cache per surat dan per waktu pembaruan, sehingga konversi tidak diulang di tiap kunjungan.
     */
    private function guideHtml(LetterType $letterType, PageCache $cache): ?string
    {
        if (! $letterType->guide_content) {
            return null;
        }

        return $cache->remember(
            'guide:'.$letterType->getKey().':'.$letterType->updated_at?->getTimestamp(),
            (int) config('performance.fragment_ttl'),
            fn () => (string) Str::markdown($letterType->guide_content, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
        );
    }

    /** Contoh surat dari data fiktif di format_options['example']; null bila tidak ada atau gagal. */
    private function exampleLetter(LetterType $letterType, LetterRenderer $renderer): ?RenderedLetter
    {
        $data = $letterType->format_options['example'] ?? null;
        if (! is_array($data)) {
            return null;
        }

        try {
            return $renderer->renderFor($letterType, $data);
        } catch (InvalidArgumentException $e) {
            report($e);

            return null;
        }
    }
}
