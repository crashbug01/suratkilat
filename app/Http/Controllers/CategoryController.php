<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterCategory;
use App\Services\Seo\JsonLd;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    public function __invoke(LetterCategory $letterCategory, JsonLd $jsonLd): View
    {
        $letterTypes = $letterCategory->letterTypes()
            ->published()
            ->orderBy('title')
            ->get();

        return view('categories.show', [
            'category' => $letterCategory,
            'letterTypes' => $letterTypes,
            'structuredData' => [
                $jsonLd->breadcrumbs([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => $letterCategory->name],
                ]),
            ],
        ]);
    }
}
