<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Source attribution, provenance, and verification evidence for an article.
 */
#[Fillable([
    'article_id',
    'revision_id',
    'url',
    'normalized_url_hash',
    'publisher_name',
    'source_type',
    'source_published_at',
    'retrieved_at',
    'evidence_excerpt',
    'content_fingerprint',
    'verification_status',
    'verification_notes',
])]
class ArticleSource extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'source_published_at' => 'datetime',
            'retrieved_at' => 'datetime',
            'verification_status' => VerificationStatus::class,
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
}
