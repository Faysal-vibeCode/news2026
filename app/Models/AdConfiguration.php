<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Provider-safe advertisement configuration linked to an approved placement.
 */
#[Fillable([
    'ad_placement_id',
    'provider_key',
    'slot_identifier',
    'safe_config_json',
    'device_visibility',
    'frequency_cap_minutes',
    'starts_at',
    'ends_at',
    'is_active',
    'updated_by',
    'name',
    'creative_media_id',
    'priority',
    'archived_at',
    'lock_version',
])]
class AdConfiguration extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'safe_config_json' => 'array',
            'frequency_cap_minutes' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AdPlacement::class, 'ad_placement_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function creative(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'creative_media_id');
    }
}
