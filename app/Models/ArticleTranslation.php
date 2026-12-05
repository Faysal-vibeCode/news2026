<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Localized editorial copy, slug, and SEO metadata for an article.
 */
#[Fillable([
    'article_id',
    'locale',
    'slug',
    'headline',
    'summary',
    'body',
    'seo_title',
    'seo_description',
    'canonical_url',
    'og_title',
    'og_description',
    'og_image_media_id',
    'robots_index',
    'verification_status',
    'published_snapshot_at',
])]
class ArticleTranslation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'verification_status' => VerificationStatus::class,
            'published_snapshot_at' => 'datetime',
        ];
    }

    public function scopeIndexable(Builder $query): Builder
    {
        return $query->where('verification_status', VerificationStatus::Verified)->where('robots_index', true);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }
}
