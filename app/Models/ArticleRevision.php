<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Immutable editorial snapshot and verification report for an article revision.
 */
#[Fillable([
    'article_id',
    'revision_no',
    'editor_id',
    'snapshot_json',
    'verification_status',
    'verification_report_json',
    'is_significant_correction',
    'correction_note',
])]
class ArticleRevision extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'revision_no' => 'integer',
            'snapshot_json' => 'array',
            'verification_status' => VerificationStatus::class,
            'verification_report_json' => 'array',
            'is_significant_correction' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ArticleSource::class, 'revision_id');
    }

    public function publicationEvents(): HasMany
    {
        return $this->hasMany(PublicationEvent::class, 'revision_id');
    }
}
