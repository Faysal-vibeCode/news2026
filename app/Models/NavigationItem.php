<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Header, footer, legal, or social menu entry scoped by locale.
 */
#[Fillable(['menu_group', 'locale', 'label', 'route_key', 'url', 'open_in_new_tab', 'sort_order', 'is_enabled'])]
class NavigationItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }
}
