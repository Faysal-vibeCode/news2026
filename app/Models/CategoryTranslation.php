<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Localized name, slug, description, and SEO metadata for a category.
 */
#[Fillable(['category_id', 'locale', 'name', 'slug', 'description', 'seo_title', 'seo_description', 'is_active'])]
class CategoryTranslation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }
}
