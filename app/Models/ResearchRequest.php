<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResearchRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['source_snapshot' => 'array', 'report_json' => 'array', 'editorial_context' => 'array', 'lock_version' => 'integer', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(ResearchEvidence::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ResearchClaim::class);
    }
}
