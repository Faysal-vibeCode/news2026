<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Typed site-wide or locale-scoped configuration entry with sensitivity flag.
 */
#[Fillable([
    'key',
    'group',
    'locale',
    'scope_key',
    'value_type',
    'value',
    'is_public',
    'is_sensitive',
    'validation_rule',
    'updated_by',
])]
class Setting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'is_sensitive' => 'boolean',
        ];
    }

    /**
     * Redact sensitive configuration values if serialized to arrays/JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $attributes = parent::toArray();

        if ($this->is_sensitive && array_key_exists('value', $attributes)) {
            $attributes['value'] = '[REDACTED]';
        }

        return $attributes;
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
