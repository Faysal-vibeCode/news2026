<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Transactional publication outbox event emitted atomically on article publish.
 */
#[Fillable(['article_id', 'revision_id', 'event_key', 'event_type', 'state', 'correlation_id', 'dispatched_at'])]
class PublicationEvent extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(ArticleRevision::class, 'revision_id');
    }

    public function socialDeliveries(): HasMany
    {
        return $this->hasMany(SocialDelivery::class);
    }
}
