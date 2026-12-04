<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetentionCase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lock_version' => 'integer'];
    }
}
