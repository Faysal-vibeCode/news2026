<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HTTP redirect mapping preserving canonical URLs across slug changes.
 */
#[Fillable(['locale', 'old_path', 'destination_path', 'status_code', 'is_active'])]
class Redirect extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }
}
