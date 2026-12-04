<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialCheck extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['report_json' => 'array', 'assessments_json' => 'array', 'advisory_json' => 'array', 'lock_version' => 'integer'];
    }
}
