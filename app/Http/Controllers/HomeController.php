<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterCategory;
use App\Services\Seo\JsonLd;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(JsonLd $jsonLd): View
    {
        $categories = LetterCategory::query()
            ->with(['letterTypes' => fn ($query) => $query->where('is_published', true)->orderBy('title')])
            ->orderBy('sort_order')
            ->get();

        return view('home', [
            'categories' => $categories,
            'structuredData' => [
                $jsonLd->webSite(
                    (string) config('site.name'),
                    route('home'),
                    'Pembuat surat resmi dan semi-resmi berbahasa Indonesia. Gratis, tanpa daftar, dan isian tidak disimpan di server.',
                ),
            ],
        ]);
    }
}
