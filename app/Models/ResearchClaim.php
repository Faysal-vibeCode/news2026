<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ResearchClaim extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['event_at' => 'datetime', 'event_date_confirmed' => 'boolean', 'is_active' => 'boolean'];
    }

    public function evidence(): BelongsToMany
    {
        return $this->belongsToMany(ResearchEvidence::class, 'research_claim_evidence')->withPivot('stance', 'quote');
    }
}
