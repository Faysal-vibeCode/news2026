<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchEvidence extends Model
{
    protected $table = 'research_evidence';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'updated_source_at' => 'datetime', 'retrieved_at' => 'datetime', 'provenance_json' => 'array', 'flags_json' => 'array'];
    }
}
