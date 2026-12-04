<?php

namespace App\Models;

use App\Enums\AdPlacementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Approved banner or interstitial advertisement placement slot.
 */
#[Fillable(['placement_key', 'placement_type', 'description', 'is_active'])]
class AdPlacement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'placement_type' => AdPlacementType::class,
            'is_active' => 'boolean',
        ];
    }

    public function configurations(): HasMany
    {
        return $this->hasMany(AdConfiguration::class);
    }
}
