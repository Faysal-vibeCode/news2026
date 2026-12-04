<?php

namespace App\Models;

use App\Enums\SocialDeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Idempotent per-channel distribution record linked to a publication event.
 */
#[Fillable([
    'publication_event_id',
    'social_account_id',
    'status',
    'remote_post_id',
    'remote_post_url',
    'payload_hash',
    'attempt_count',
    'next_retry_at',
    'delivered_at',
    'last_error_redacted',
    'payload_json', 'attempt_started_at', 'is_simulated', 'provider_media_json',
])]
class SocialDelivery extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => SocialDeliveryStatus::class,
            'attempt_count' => 'integer',
            'next_retry_at' => 'datetime',
            'delivered_at' => 'datetime',
            'payload_json' => 'array',
            'provider_media_json' => 'array',
            'attempt_started_at' => 'datetime',
            'is_simulated' => 'boolean',
        ];
    }

    public function publicationEvent(): BelongsTo
    {
        return $this->belongsTo(PublicationEvent::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SocialAttempt::class)->orderBy('attempt_no');
    }
}
