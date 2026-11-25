<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterType;
use App\Services\Letter\LetterRenderer;
use App\Services\Letter\RenderedLetter;
use App\Services\Seo\JsonLd;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

class LetterTypeController extends Controller
{
    public function __invoke(LetterType $letterType, JsonLd $jsonLd, LetterRenderer $renderer): View
    {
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
            'exampleLetter' => $this->exampleLetter($letterType, $renderer),
            'relatedLetters' => $letterType->relatedLetters(),
        ]);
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
