<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchSource extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'approved_at' => 'datetime', 'lock_version' => 'integer', 'reserved_requests' => 'integer', 'credibility_json' => 'array'];
    }
}
