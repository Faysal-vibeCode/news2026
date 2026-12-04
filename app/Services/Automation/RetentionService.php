<?php

namespace App\Services\Automation;

use App\Enums\ArticleContentType;
use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\Media;
use App\Models\RetentionCase;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MediaUsageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RetentionService
{
    public const ANCHORS = ['undecided', 'created_at', 'published_at', 'generation_completed_at'];

    public function proposedPolicy(): array
    {
        return [
            'status' => 'PROPOSED ONLY — D09 NOT APPROVED',
            'anchor' => 'actual_publication_timestamp',
            'elapsed_hours' => 168,
            'scope' => 'human_classified_fully_ai_generated_exact_revision',
            'deletion_behavior' => 'permanent_article_content_deletion',
            'manual_news' => 'EXCLUDED',
            'legal_pages' => 'EXCLUDED',
            'shared_media' => 'PRESERVE',
            'evidence_revisions_audit_publication_events' => 'PRESERVE INTEGRITY; VERIFY CONTENT AND RECORD BOUNDARY',
            'executor' => 'NOT IMPLEMENTED — OWNER APPROVAL REQUIRED',
            'public_removal_contract' => [
                'article_home_category_search' => 'remove eligibility atomically before cache invalidation',
                'expired_url_status' => 410,
                'sitemap' => 'integrate when implemented',
                'activation_prerequisites' => ['explicit_owner_approval', 'verified_backup', 'verified_recovery', 'verified_relationship_integrity'],
            ],
            'destructive_execution' => false,
        ];
    }

    public function classify(Article $record, int $revision, string $notes, User $actor): RetentionCase
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('settings.manage');
        Gate::forUser($actor)->authorize('update', $record);

        return DB::transaction(function () use ($record, $revision, $notes, $actor) {
            $article = Article::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($article->current_revision_id !== $revision) {
                throw new DomainConflictException('Article revision changed before origin classification.');
            }
            if ($article->content_type !== ArticleContentType::News || ! $article->is_ai_assisted || ! AiRun::where('article_id', $article->id)->where('task', 'draft')->where('status', 'completed')->exists()) {
                throw new AiOperationException('FULL AI ORIGIN REQUIRES RECORDED GENERATION AND HUMAN CLASSIFICATION');
            }
            if ($existing = RetentionCase::where('article_revision_id', $revision)->first()) {
                return $existing;
            }
            $case = RetentionCase::create(['article_id' => $article->id, 'article_revision_id' => $revision, 'classified_by' => $actor->id, 'origin' => 'fully_ai_generated', 'classification_notes' => $notes])->refresh();
            app(AuditLogService::class)->record('retention.origin_classified', 'retention_case', $case->id, ['article_id' => $article->id, 'revision_id' => $revision, 'origin' => 'fully_ai_generated'], $actor->id);

            return $case;
        });
    }

    public function preview(string $anchor = 'undecided'): array
    {
        if (! in_array($anchor, self::ANCHORS, true)) {
            throw new AiOperationException('UNKNOWN RETENTION PREVIEW ANCHOR');
        }
        $rows = [];
        foreach (RetentionCase::orderBy('id')->limit(100)->get() as $case) {
            $article = Article::findOrFail($case->article_id);
            $ai = AiRun::where('article_id', $article->id)->where('task', 'draft')->where('status', 'completed')->latest('id')->first();
            $start = match ($anchor) {
                'created_at' => $article->created_at, 'published_at' => $article->published_at, 'generation_completed_at' => $ai?->finished_at, default => null
            };
            $expires = $start?->copy()->utc()->addHours(168);
            $current = $article->content_type === ArticleContentType::News && $case->origin === 'fully_ai_generated' && $article->current_revision_id === $case->article_revision_id && $article->is_ai_assisted && $ai !== null;
            $media = [];
            $ids = array_filter(array_merge([$article->featured_media_id], $article->media()->pluck('media.id')->all(), $article->translations()->pluck('og_image_media_id')->all()));
            foreach (Media::whereIn('id', array_unique($ids))->get() as $item) {
                $references = app(MediaUsageService::class)->references($item);
                $media[] = ['id' => $item->id, 'reference_count' => count($references), 'action' => 'PRESERVE'];
            }
            $rows[] = ['case_id' => $case->id, 'article_id' => $article->id, 'revision_id' => $case->article_revision_id, 'origin' => $case->origin, 'classification_current' => $current, 'proposed_anchor' => $anchor, 'proposed_anchor_at' => $start?->utc()->toAtomString(), 'would_expire_at' => $expires?->toAtomString(), 'age_eligible' => $current && $expires !== null && $expires->lte(now()->utc()), 'action' => 'HOLD — POLICY NOT APPROVED', 'protections' => ['manual_news_excluded', 'legal_pages_excluded', 'source_evidence_preserved', 'editorial_revisions_preserved', 'publication_events_preserved', 'audit_preserved', 'media_preserved'], 'media' => $media];
        }

        return ['dry_run' => true, 'days' => 7, 'anchor_is_policy_approval' => false, 'retention_policy' => 'D09 PENDING', 'destructive_execution' => 'DISABLED', 'as_of_utc' => now()->utc()->toAtomString(), 'candidate_limit' => 100, 'cases' => $rows];
    }

    public function requestDeletion(RetentionCase $record, int $version, string $notes, User $actor): RetentionCase
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('settings.manage');

        return DB::transaction(function () use ($record, $version, $notes, $actor) {
            $case = RetentionCase::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($case->lock_version !== $version) {
                throw new DomainConflictException('Retention case changed. Reload before requesting review.');
            }
            $case->update(['state' => 'policy_hold', 'lock_version' => $case->lock_version + 1]);
            app(AuditLogService::class)->record('retention.deletion_review_held', 'retention_case', $case->id, ['reason' => $notes, 'destructive_execution' => false, 'policy' => 'D09 pending'], $actor->id);

            return $case;
        });
    }
}
