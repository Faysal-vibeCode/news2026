<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracked execution record for an AI generation or verification run.
 */
#[Fillable([
    'research_request_id',
    'validation_json',
    'article_revision_id',
    'ai_provider_id',
    'article_id',
    'run_key',
    'locale',
    'status',
    'source_reference_hash',
    'prompt_version',
    'usage_json',
    'error_category',
    'error_message_redacted',
    'started_at',
    'finished_at',
    'actor_id', 'task', 'model_identifier', 'request_payload', 'result_json', 'reserved_tokens',
])]
#[Hidden(['request_payload'])]
class AiRun extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'usage_json' => 'array',
            'validation_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'request_payload' => 'encrypted:array',
            'result_json' => 'array',
            'reserved_tokens' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function localeConfig(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale', 'code');
    }
}
