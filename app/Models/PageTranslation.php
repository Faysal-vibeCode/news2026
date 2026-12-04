<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Localized title, sanitized body, and SEO fields for an editable page.
 */
#[Fillable([
    'page_id',
    'locale',
    'title',
    'slug',
    'body_sanitized',
    'seo_title',
    'seo_description',
    'canonical_url',
    'robots_directive',
    'effective_at',
    'published_at',
])]
class PageTranslation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }
}
