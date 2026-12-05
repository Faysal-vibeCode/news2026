<?php

namespace App\Models;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Core news/blog editorial entity with verification, revision pointer, and publication state.
 */
#[Fillable([
    'author_id',
    'category_id',
    'featured_media_id',
    'content_type',
    'status',
    'verification_status',
    'is_featured',
    'is_story',
    'story_expires_at',
    'is_ai_assisted',
    'ai_disclosure_label',
    'event_date',
    'event_occurred_at',
    'scheduled_at',
    'published_at',
    'last_significant_corrected_at',
    'correction_reason',
    'current_revision_id',
])]
class Article extends Model
{
    use HasFactory;

    public const AI_DRAFT_DISCLOSURE = 'AI-assisted draft; editorial review required';

    protected function casts(): array
    {
        return [
            'content_type' => ArticleContentType::class,
            'status' => ArticleStatus::class,
            'verification_status' => VerificationStatus::class,
            'is_featured' => 'boolean',
            'is_story' => 'boolean',
            'story_expires_at' => 'datetime',
            'is_ai_assisted' => 'boolean',
            'event_date' => 'date',
            'event_occurred_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'last_significant_corrected_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)
            ->whereNotNull('published_at');
    }

    /**
     * Public pages only. Stricter than scopePublished: verified, already published, and not an expired story.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), ArticleStatus::Published)
            ->whereNotNull($this->qualifyColumn('published_at'))
            ->where($this->qualifyColumn('published_at'), '<=', now())
            ->where($this->qualifyColumn('verification_status'), VerificationStatus::Verified)
            ->where(function (Builder $query): void {
                $query->whereNull($this->qualifyColumn('story_expires_at'))
                    ->orWhere($this->qualifyColumn('story_expires_at'), '>', now());
            });
    }

    public function significantCorrectionAt(): ?CarbonInterface
    {
        $correction = $this->last_significant_corrected_at;

        return $correction && $this->published_at && $correction->betweenIncluded($this->published_at, now())
            ? $correction
            : null;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(ArticleRevision::class, 'current_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->orderBy('revision_no');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ArticleSource::class);
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'article_media')
            ->withPivot(['role', 'sort_order', 'caption_override'])
            ->withTimestamps();
    }

    public function publicationEvents(): HasMany
    {
        return $this->hasMany(PublicationEvent::class);
    }

    public function aiRuns(): HasMany
    {
        return $this->hasMany(AiRun::class);
    }
}
