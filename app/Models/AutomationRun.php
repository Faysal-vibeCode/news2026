<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationRun extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['configuration_json' => 'array', 'history_json' => 'array', 'lock_version' => 'integer', 'due_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
