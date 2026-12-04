<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * AI provider adapter configuration with encrypted credentials at rest.
 */
#[Fillable([
    'provider_key',
    'display_name',
    'model_identifier',
    'encrypted_credentials',
    'is_active',
    'daily_quota_limit',
    'timeout_seconds',
    'schedule_cron',
    'settings_json',
    'lock_version',
])]
#[Hidden(['encrypted_credentials'])]
class AiProvider extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'encrypted_credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'daily_quota_limit' => 'integer',
            'timeout_seconds' => 'integer',
            'settings_json' => 'array',
            'lock_version' => 'integer',
        ];
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AiRun::class);
    }
}
