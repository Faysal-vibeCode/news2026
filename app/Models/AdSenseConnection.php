<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AdSenseConnection extends Model
{
    protected $table = 'adsense_connections';

    protected $fillable = [
        'owner_id', 'state', 'credentials', 'choices', 'account', 'reporting_timezone',
        'expires_at', 'last_synced_at', 'retry_at',
    ];

    protected $hidden = ['credentials', 'choices'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'choices' => 'array',
            'expires_at' => 'immutable_datetime',
            'last_synced_at' => 'immutable_datetime',
            'retry_at' => 'immutable_datetime',
        ];
    }
}
