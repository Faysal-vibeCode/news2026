<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Jobs\FanOutSocialPublication;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleTranslation;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\EditorialCheck;
use App\Models\Locale;
use App\Models\PublicationEvent;
use App\Models\RetentionCase;
use App\Models\User;
use App\Services\Ai\EditorProposal;
use App\Services\Research\DuplicateCandidateIndex;
use App\Services\Research\ResearchService;
use App\Services\Social\SocialConfiguration;
use App\Services\Social\SocialTransport;
use App\Support\CmsContent;
use App\Support\InputSanitizer;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ArticleCmsService
{
    public const ACTIONS = ['submit', 'verify', 'reject', 'approve', 'schedule', 'cancel-schedule', 'publish', 'withdraw', 'delete'];

    private const ARTICLE_FIELDS = ['author_id', 'category_id', 'content_type', 'featured_media_id', 'is_featured', 'is_story', 'story_expires_at', 'event_date', 'event_occurred_at'];

    private const TRANSLATION_FIELDS = ['locale', 'headline', 'slug', 'summary', 'body', 'seo_title', 'seo_description', 'canonical_url', 'og_title', 'og_description', 'og_image_media_id', 'robots_index'];

    public function __construct(private readonly AuditLogService $audit) {}

    public function workingCopy(Article $article): array
    {
        $revision = $article->currentRevision;
        if ($revision && isset($revision->snapshot_json['translations'])) {
            return $revision->snapshot_json;
        }

        return [
            'article' => Arr::only($article->attributesToArray(), self::ARTICLE_FIELDS),
            'translations' => $article->translations->mapWithKeys(fn ($t) => [$t->locale => Arr::only($t->attributesToArray(), self::TRANSLATION_FIELDS)])->all(),
            'sources' => $article->sources->map(fn ($s) => Arr::only($s->attributesToArray(), ['url', 'publisher_name', 'source_type', 'source_published_at', 'retrieved_at', 'evidence_excerpt', 'verification_notes']))->all(),
            'status' => $article->status?->value ?? 'draft',
            'verification_status' => $article->verification_status?->value ?? 'pending',
            'correction_reason' => $article->correction_reason,
        ];
    }

    public function save(?Article $record, array $data, User $actor): Article
    {
        return DB::transaction(function () use ($record, $data, $actor) {
            $article = $record ? Article::whereKey($record->id)->lockForUpdate()->firstOrFail() : new Article;
            Gate::forUser($actor)->authorize($article->exists ? 'update' : 'create', $article->exists ? $article : Article::class);
            if ($article->exists) {
                CmsContent::checkVersion($article, $data['revision_id']);
            }
            $copy = $article->exists ? $this->workingCopy($article) : ['translations' => [], 'sources' => []];
            $locale = $data['locale'];
            $translation = Arr::only($data, self::TRANSLATION_FIELDS);
            $translation['focus_keyword'] = array_key_exists('focus_keyword', $data)
                ? $data['focus_keyword']
                : ($copy['translations'][$locale]['focus_keyword'] ?? null);
            if (! empty($data['editor_ai_run_id'])) {
                $run = AiRun::findOrFail($data['editor_ai_run_id']);
                $binding = $run->request_payload['editor_binding'] ?? [];
                $target = $run->request_payload['editor_context']['target_locale'] ?? $run->locale;
                $this->require($actor->can('ai.manage') && $run->actor_id === $actor->id && $run->status === 'completed'
                    && in_array($run->task, EditorProposal::TASKS, true) && array_key_exists('article_id', $binding)
                    && $binding['article_id'] === $article->id && (int) $binding['revision_id'] === (int) $article->current_revision_id
                    && $locale === $target, 'editor_ai_run_id', 'The proposal does not belong to this working revision and language.');
                $translation['ai_editor_proposal'] = ['run_id' => $run->id, 'task' => $run->task, 'model' => $run->model_identifier];
            } elseif (isset($copy['translations'][$locale]['ai_editor_proposal'])) {
                $translation['ai_editor_proposal'] = $copy['translations'][$locale]['ai_editor_proposal'];
            }
            $translation['body'] = InputSanitizer::sanitizeBasicRichText($data['body'] ?? '');
            $this->checkSlug($article, $locale, $translation['slug']);
            if ($article->published_at) {
                $live = $article->translations()->where('locale', $locale)->first();
                $this->require(! $live || $live->slug === $translation['slug'], 'slug', 'Published URLs are locked. Keep the existing slug.');
                $this->require($data['content_type'] === $article->content_type->value, 'content_type', 'The published content type is locked.');
                if ($data['is_significant_correction'] ?? true) {
                    $this->require(! empty($data['correction_reason']), 'correction_reason', 'Describe the substantive correction before saving.');
                }
            }
            CmsContent::checkMedia($data['featured_media_id'] ?? null, false, true);
            CmsContent::checkMedia($data['og_image_media_id'] ?? null, false, true);
            $copy['article'] = Arr::only($data, self::ARTICLE_FIELDS);
            foreach (['story_expires_at', 'event_occurred_at'] as $field) {
                $copy['article'][$field] = CmsContent::utcDate($copy['article'][$field] ?? null);
            }
            $copy['translations'][$locale] = $translation;
            $copy['sources'] = array_values($data['sources'] ?? []);
            foreach ($copy['sources'] as &$source) {
                $source['retrieved_at'] = CmsContent::utcDate($source['retrieved_at']);
                $source['source_published_at'] = CmsContent::utcDate($source['source_published_at'] ?? null);
            }
            unset($source);
            $copy['status'] = $article->published_at ? 'needs_review' : 'draft';
            $copy['verification_status'] = 'pending';
            $copy['correction_reason'] = $data['correction_reason'] ?? $article->correction_reason;
            $copy['is_significant_correction'] = $article->published_at !== null && (bool) ($data['is_significant_correction'] ?? true);
            unset($copy['verification_report'], $copy['approval'], $copy['scheduled_at']);
            if (! $article->exists) {
                $article->fill($copy['article']);
                $article->status = ArticleStatus::Draft;
                $article->verification_status = VerificationStatus::Pending;
                $article->save();
            }
            $revision = $this->revise($article, $copy, $actor, 'article.saved');
            if (! $article->published_at) {
                $this->apply($article, $copy, false, $revision->id);
            }

            return $article->refresh();
        }, 3);
    }

    public function action(Article $record, string $action, array $data, User $actor): ?Article
    {
        return DB::transaction(function () use ($record, $action, $data, $actor) {
            $article = Article::whereKey($record->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $article);
            $permission = match ($action) {
                'approve', 'schedule', 'cancel-schedule', 'publish', 'withdraw' => 'publish',
                'delete' => 'delete',
                default => 'update',
            };
            Gate::forUser($actor)->authorize($permission, $article);
            CmsContent::checkVersion($article, $data['revision_id']);
            $copy = $this->workingCopy($article);
            $state = $copy['status'];
            $this->require(in_array($action, self::ACTIONS, true), 'action', 'Unknown editorial action.');
            if ($action === 'delete') {
                $this->require(! EditorialCheck::where('article_id', $article->id)->exists(), 'article', 'Retain factual assessment history; destructive review-record policy is not approved.');
                $this->require(! $article->published_at && $article->publicationEvents()->doesntExist(), 'article', 'Published history must be retained. Withdraw this article instead.');
                $this->require(! AutomationRun::where('article_id', $article->id)->exists() && ! RetentionCase::where('article_id', $article->id)->exists(), 'article', 'Automation-linked or retention-classified articles require the protected deletion review; no destructive retention policy is approved.');
                $this->audit->record('article.deleted', 'article', $article->id, [], $actor->id);
                $article->current_revision_id = null;
                $article->save();
                $article->sources()->delete();
                $article->translations()->delete();
                $article->revisions()->delete();
                $article->delete();

                return null;
            }
            switch ($action) {
                case 'submit':
                    $this->require(in_array($state, ['draft', 'needs_review'], true), 'status', 'Only a draft or review item can be submitted.');
                    $this->publicationChecklist($article, $copy, false);
                    $copy['status'] = 'verification_pending';
                    break;
                case 'verify':
                    Gate::forUser($actor)->authorize('articles.verify');
                    $this->require($state === 'verification_pending', 'status', 'Submit this revision for verification first.');
                    $this->publicationChecklist($article, $copy, false);
                    foreach ($copy['sources'] as $source) {
                        $this->require(! empty($source['evidence_excerpt']) && ! empty($source['verification_notes']), 'sources', 'Each source needs recorded evidence and verification notes.');
                    }
                    $this->require(! empty($data['notes']), 'notes', 'Record the actual verification findings.');
                    $copy['verification_status'] = 'verified';
                    $copy['status'] = 'verified';
                    $copy['verification_report'] = ['reviewer_id' => $actor->id, 'reviewed_at' => now()->toAtomString(), 'notes' => $data['notes'], 'method' => 'manual'];
                    break;
                case 'reject':
                    Gate::forUser($actor)->authorize('articles.verify');
                    $this->require(in_array($state, ['verification_pending', 'verified', 'approved'], true), 'status', 'This revision is not under review.');
                    $copy['status'] = 'needs_review';
                    $copy['verification_status'] = 'rejected';
                    unset($copy['approval']);
                    break;
                case 'approve':
                    $this->require($state === 'verified', 'status', 'Only a verified revision may be approved.');
                    $this->publicationChecklist($article, $copy, true);
                    $copy['status'] = 'approved';
                    $copy['approval'] = ['actor_id' => $actor->id, 'approved_at' => now()->toAtomString(), 'notes' => $data['notes'] ?? ''];
                    break;
                case 'schedule':
                    $this->require($state === 'approved', 'status', 'Approve this revision before scheduling.');
                    $this->require(! empty($data['scheduled_at']) && Carbon::parse($data['scheduled_at'], 'UTC')->isFuture(), 'scheduled_at', 'Choose a future UTC date and time.');
                    $copy['scheduled_at'] = Carbon::parse($data['scheduled_at'], 'UTC')->utc()->toAtomString();
                    $copy['status'] = 'scheduled';
                    break;
                case 'cancel-schedule':
                    $this->require($state === 'scheduled', 'status', 'This revision is not scheduled.');
                    $copy['status'] = 'approved';
                    unset($copy['scheduled_at']);
                    break;
                case 'publish':
                    app(EditorialValidationService::class)->guard($article, $copy, true);
                    $this->require(in_array($state, ['approved', 'scheduled'], true), 'status', 'Only an approved revision may be published.');
                    $this->require($state !== 'scheduled' || Carbon::parse($copy['scheduled_at'])->lte(now()), 'scheduled_at', 'The scheduled publication time has not arrived.');
                    $this->publicationChecklist($article, $copy, true);
                    $this->require(! empty($copy['approval']['actor_id']), 'approval', 'Editorial approval is required.');
                    $copy['status'] = 'published';
                    break;
                case 'withdraw':
                    $this->require($article->status === ArticleStatus::Published, 'status', 'Only a published article may be withdrawn.');
                    $this->require(! empty($data['notes']), 'notes', 'Record the withdrawal reason.');
                    $copy['status'] = 'withdrawn';
                    $article->status = ArticleStatus::Withdrawn;
                    $article->save();
                    break;
            }
            $firstPublication = $article->published_at === null;
            $revision = $this->revise($article, $copy, $actor, 'article.'.$action, $data['notes'] ?? null);
            if ($action === 'publish') {
                $this->apply($article, $copy, true, $revision->id);
                if ($firstPublication) {
                    $event = PublicationEvent::create(['article_id' => $article->id, 'revision_id' => $revision->id, 'event_key' => 'article:'.$article->id.':publish', 'event_type' => 'publish', 'state' => 'pending']);
                    DB::afterCommit(static function () use ($event): void {
                        try {
                            // The scheduler can recover a committed event if enqueue fails.
                            $settings = app(SocialConfiguration::class)->current();
                            $transport = app(SocialTransport::class);
                            if ($settings['enabled'] && array_filter($settings['platforms'], $transport->enabled(...))) {
                                FanOutSocialPublication::dispatch($event->id);
                            }
                        } catch (\Throwable) {
                            // Website publication is already committed.
                        }
                    });
                }
            } elseif (! $article->published_at) {
                $article->status = ArticleStatus::from($copy['status']);
                $article->verification_status = VerificationStatus::from($copy['verification_status']);
                $article->scheduled_at = $copy['scheduled_at'] ?? null;
                $article->save();
            }

            return $article->refresh();
        }, 3);
    }

    private function publicationChecklist(Article $article, array $copy, bool $verified): void
    {
        app(EditorialValidationService::class)->guard($article, $copy);
        app(ResearchService::class)->publicationGuard($article);
        $this->require(count($copy['translations']) > 0, 'headline', 'Add editorial copy.');
        foreach ($copy['translations'] as $locale => $translation) {
            $this->require(Locale::where('code', $locale)->where('is_active', true)->exists(), 'locale', 'Every content language must be active.');
            $this->require(CmsContent::hasText($translation['body'] ?? '') && CmsContent::hasText($translation['headline'] ?? ''), 'body', 'Every translation needs a headline and substantive body.');
            $this->checkSlug($article, $locale, $translation['slug']);
        }
        $this->require(Category::whereKey($copy['article']['category_id'])->where('is_active', true)->exists(), 'category_id', 'Select an active category.');
        $this->require(User::whereKey($copy['article']['author_id'])->where('status', 'active')->exists(), 'author_id', 'Select an active author.');
        CmsContent::checkMedia($copy['article']['featured_media_id'] ?? null, true);
        foreach ($copy['translations'] as $translation) {
            CmsContent::checkMedia($translation['og_image_media_id'] ?? null);
        }
        $sources = $copy['sources'] ?? [];
        $this->require(count($sources) > 0, 'sources', 'Record authentic source attribution before review.');
        $this->require(collect($sources)->contains(fn ($s) => in_array($s['source_type'], ['primary', 'official'], true)), 'sources', 'Include recorded primary or official evidence.');
        $hashes = [];
        foreach ($sources as $source) {
            $url = $source['url'] ?? '';
            $this->require(InputSanitizer::normalizeSafeUrl($url, false, true) !== null && ! parse_url($url, PHP_URL_USER), 'sources', 'Use valid HTTPS source URLs without credentials.');
            $hash = $this->sourceHash($url);
            $this->require(! isset($hashes[$hash]), 'sources', 'Remove duplicate source URLs.');
            $hashes[$hash] = true;
        }
        if (! empty($copy['article']['story_expires_at'])) {
            $this->require(Carbon::parse($copy['article']['story_expires_at'])->isFuture(), 'story_expires_at', 'The story expiration must be in the future.');
        }
        if ($verified) {
            $this->require(($copy['verification_status'] ?? '') === 'verified' && ! empty($copy['verification_report']['reviewer_id']), 'verification', 'Record manual verification of this revision.');
        }
    }

    private function revise(Article $article, array $copy, User $actor, string $action, ?string $note = null): ArticleRevision
    {
        $previous = $article->current_revision_id;
        $revision = $article->revisions()->create([
            'revision_no' => (int) $article->revisions()->max('revision_no') + 1,
            'editor_id' => $actor->id,
            'snapshot_json' => $copy,
            'verification_status' => $copy['verification_status'] ?? 'pending',
            'verification_report_json' => $copy['verification_report'] ?? null,
            'is_significant_correction' => (bool) ($copy['is_significant_correction'] ?? false),
            'correction_note' => $copy['correction_reason'] ?? null,
        ]);
        $article->current_revision_id = $revision->id;
        $article->save();
        $article->unsetRelation('currentRevision');
        app(EditorialValidationService::class)->carryForward($previous, $revision);
        $this->audit->record($action, 'article', $article->id, ['revision_id' => $revision->id, 'status' => $copy['status'], 'note' => $note], $actor->id);

        return $revision;
    }

    private function apply(Article $article, array $copy, bool $publish, int $revisionId): void
    {
        $wasPublished = $article->published_at !== null;
        $article->fill($copy['article']);
        $article->status = ArticleStatus::from($copy['status']);
        $article->verification_status = VerificationStatus::from($copy['verification_status']);
        if ($publish) {
            $article->published_at ??= now();
            $article->scheduled_at = null;
            if ($wasPublished && ($copy['is_significant_correction'] ?? false)) {
                $article->last_significant_corrected_at = now();
                $article->correction_reason = $copy['correction_reason'];
            }
        }
        if (collect($copy['translations'])->contains(fn ($translation) => isset($translation['ai_editor_proposal']))) {
            $article->is_ai_assisted = true;
            $article->ai_disclosure_label ??= Article::AI_DRAFT_DISCLOSURE;
        }
        $article->save();
        foreach ($copy['translations'] as $locale => $translation) {
            $translation['verification_status'] = $publish ? 'verified' : 'pending';
            $translation['published_snapshot_at'] = $publish ? now() : null;
            $article->translations()->updateOrCreate(['locale' => $locale], Arr::except($translation, ['focus_keyword', 'ai_editor_proposal']));
        }
        // Old evidence stays inside immutable revisions; only the current attribution is public.
        $article->sources()->delete();
        foreach ($copy['sources'] as $source) {
            $article->sources()->create($source + ['revision_id' => $revisionId, 'normalized_url_hash' => $this->sourceHash($source['url']), 'verification_status' => $publish ? 'verified' : 'pending']);
        }
        $article->unsetRelation('translations')->unsetRelation('sources');
        app(DuplicateCandidateIndex::class)->refresh($article);
    }

    private function checkSlug(Article $article, string $locale, string $slug): void
    {
        $this->require(! ArticleTranslation::where('locale', $locale)->where('slug', $slug)->when($article->exists, fn ($q) => $q->where('article_id', '!=', $article->id))->exists(), 'slug', 'This language already has an article with that slug.');
    }

    private function sourceHash(string $url): string
    {
        $parts = parse_url($url);
        $normalized = strtolower($parts['scheme']).'://'.strtolower($parts['host']);
        if (isset($parts['port']) && $parts['port'] !== 443) {
            $normalized .= ':'.$parts['port'];
        }
        $normalized .= $parts['path'] ?? '/';
        $normalized .= isset($parts['query']) ? '?'.$parts['query'] : '';

        return hash('sha256', $normalized);
    }

    private function require(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
