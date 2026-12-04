<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Structured, bounded configurable section attached to an editable page.
 */
#[Fillable(['page_id', 'section_key', 'locale', 'locale_scope', 'settings_json', 'sort_order', 'is_enabled'])]
class PageSection extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'settings_json' => 'array',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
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
