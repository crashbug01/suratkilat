<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LetterTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $field_schema
 * @property array<string, mixed>|null $format_options
 * @property bool $is_published
 */
class LetterType extends Model
{
    /** @use HasFactory<LetterTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'meta_title',
        'meta_description',
        'intro',
        'field_schema',
        'body_template',
        'format_options',
        'guide_content',
        'is_published',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'field_schema' => 'array',
            'format_options' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** URL memakai slug: /surat-izin-sakit. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<LetterType>  $query
     * @return Builder<LetterType>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Surat terkait untuk tautan internal (PRD 11.1): lebih dulu dari kategori yang sama, lalu
     * dilengkapi dari kategori lain. Urutan tetap (judul) agar hasilnya stabil dan bisa di-cache.
     *
     * @return Collection<int, LetterType>
     */
    public function relatedLetters(int $limit = 4): Collection
    {
        $same = self::query()
            ->published()
            ->where('category_id', $this->category_id)
            ->whereKeyNot($this->getKey())
            ->orderBy('title')
            ->limit($limit)
            ->get();

        if ($same->count() >= $limit) {
            return $same;
        }

        $others = self::query()
            ->published()
            ->where('category_id', '!=', $this->category_id)
            ->orderBy('title')
            ->limit($limit - $same->count())
            ->get();

        return $same->concat($others)->values();
    }

    /** @return BelongsTo<LetterCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LetterCategory::class, 'category_id');
    }

    /** @return HasMany<Faq, $this> */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('sort_order');
    }

    /** @return BelongsToMany<Article, $this> */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_letter_type');
    }
}
