<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Authorized social platform channel configuration with encrypted credentials.
 */
#[Fillable([
    'platform',
    'account_name',
    'remote_account_key',
    'encrypted_credentials',
    'permissions_json',
    'permission_state',
    'is_active',
    'authorized_by', 'verified_at', 'credential_expires_at', 'refresh_started_at',
    'authorization_version', 'start_event_id', 'is_simulated', 'distribution_json',
])]
#[Hidden(['encrypted_credentials'])]
class SocialAccount extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'encrypted_credentials' => 'encrypted:array',
            'permissions_json' => 'array',
            'is_active' => 'boolean',
            'is_simulated' => 'boolean',
            'verified_at' => 'datetime',
            'credential_expires_at' => 'datetime',
            'refresh_started_at' => 'datetime',
            'authorization_version' => 'integer',
            'start_event_id' => 'integer',
            'distribution_json' => 'array',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SocialDelivery::class);
    }
}
