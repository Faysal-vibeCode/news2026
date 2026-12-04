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
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SocialDelivery::class);
    }
}
