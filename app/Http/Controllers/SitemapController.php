<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterCategory;
use App\Models\LetterType;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\Response;

/**
 * GET /sitemap.xml (FR-08). Memuat beranda, kategori yang punya surat terbit, setiap surat terbit,
 * dan halaman statis. Surat draf tidak pernah masuk. <lastmod> hanya diisi bila datanya akurat.
 */
class SitemapController extends Controller
{
    public function __invoke(SitemapBuilder $builder): Response
    {
        $types = LetterType::query()->published()->orderBy('slug')->get(['id', 'slug', 'category_id', 'updated_at']);

        $entries = [
            ['loc' => route('home'), 'lastmod' => $types->max('updated_at')],
        ];

        $categories = LetterCategory::query()->orderBy('sort_order')->get(['id', 'slug']);
        foreach ($categories as $category) {
            $inCategory = $types->where('category_id', $category->id);
            if ($inCategory->isEmpty()) {
                continue;
            }
            $entries[] = ['loc' => route('category.show', $category), 'lastmod' => $inCategory->max('updated_at')];
        }

        foreach ($types as $type) {
            $entries[] = ['loc' => route('letter.show', $type), 'lastmod' => $type->updated_at];
        }

        foreach (['page.tentang', 'page.kontak', 'page.privacy', 'page.terms'] as $page) {
            $entries[] = ['loc' => route($page)];
        }

        return response($builder->build($entries), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
