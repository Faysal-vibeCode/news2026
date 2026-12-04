<?php

namespace App\Services\Automation;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Jobs\AdvanceAutomationRun;
use App\Jobs\DiscoverResearch;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\Locale;
use App\Models\ResearchRequest;
use App\Models\User;
use App\Services\Ai\AiEngine;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\AuditLogService;
use App\Services\Research\ResearchReview;
use App\Services\Research\ResearchService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AutomationService
{
    public const TERMINAL = ['draft_ready', 'published', 'cancelled', 'failed', 'stale'];

    public const RUNNABLE = ['queued', 'researching', 'primary_review', 'secondary_review', 'ready_to_generate', 'generating', 'publication_pending'];

    public function startDraft(User $actor, string $token, int $category, string $locale, ?string $dailyKey = null): AutomationRun
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('create', Article::class);

        return DB::transaction(function () use ($actor, $token, $category, $locale, $dailyKey) {
            $settings = app(AutomationConfiguration::class)->current(true);
            $this->enabled($settings);
            if ($settings['mode'] !== 'draft_only' || ! in_array($category, $settings['category_ids'], true) || ! in_array($locale, $settings['locales'], true)) {
                throw new AiOperationException('AUTOMATION SCOPE NOT CONFIGURED');
            }
            $key = hash('sha256', $dailyKey ?? 'manual|'.$actor->id.'|'.$token);
            if ($existing = AutomationRun::where('run_key', $key)->first()) {
                if ($existing->category_id !== $category || $existing->locale !== $locale) {
                    throw new DomainConflictException('Request token belongs to a different automation scope.');
                }

                return $existing;
            }
            $this->capacity($settings);
            $this->activeScope($category, $locale);
            $run = AutomationRun::create(['run_key' => $key, 'request_token' => $token, 'mode' => 'draft_only', 'actor_id' => $actor->id, 'category_id' => $category, 'locale' => $locale, 'configuration_json' => $settings, 'configuration_hash' => app(AutomationConfiguration::class)->fingerprint($settings), 'history_json' => [['state' => 'queued', 'at' => now()->utc()->toAtomString(), 'reason' => $dailyKey ? 'daily_schedule' : 'explicit_request']]])->refresh();
            app(AuditLogService::class)->record('automation.reserved', 'automation_run', $run->id, ['mode' => $run->mode], $actor->id);

            return $run;
        });
    }

    private function enabled(array $settings): void
    {
        if (! $settings['enabled']) {
            throw new AiOperationException('AUTOMATION MASTER OFF');
        }
    }

    private function activeScope(int $category, string $locale): void
    {
        if (! Category::whereKey($category)->where('is_active', true)->exists() || ! Locale::where('code', $locale)->where('is_active', true)->exists()) {
            throw new AiOperationException('CATEGORY OR LANGUAGE DISABLED');
        }
    }

    private function capacity(array $settings): void
    {
        if (AutomationRun::where('created_at', '>=', now()->utc()->startOfDay())->count() >= $settings['daily_limit']) {
            throw new AiOperationException('AUTOMATION DAILY RUN LIMIT');
        }
        if (AutomationRun::whereNotIn('state', self::TERMINAL)->count() >= $settings['max_concurrent']) {
            throw new AiOperationException('AUTOMATION CONCURRENCY LIMIT');
        }
    }

    public function tick(): array
    {
        $configuration = app(AutomationConfiguration::class);
        $settings = $configuration->current();
        if (! $settings['enabled']) {
            return ['master' => 'OFF', 'reserved' => 0, 'advanced' => 0];
        }
        $actor = User::find($settings['actor_id']);
        if (! $actor || ! Gate::forUser($actor)->allows('ai.manage')) {
            return ['master' => 'BLOCKED — ACTOR ACCESS', 'reserved' => 0, 'advanced' => 0];
        }
        $reserved = 0;
        $blocked = [];
        if ($settings['mode'] === 'draft_only') {
            $local = CarbonImmutable::now($settings['timezone']);
            if ($local->format('H:i') >= $settings['daily_time']) {
                foreach ($settings['category_ids'] as $category) {
                    foreach ($settings['locales'] as $locale) {
                        try {
                            $key = 'daily|'.$configuration->fingerprint($settings).'|'.$local->toDateString().'|'.$category.'|'.$locale;
                            $run = $this->startDraft($actor, (string) Str::uuid(), $category, $locale, $key);
                            if ($run->wasRecentlyCreated) {
                                $reserved++;
                            }
                        } catch (\Throwable $e) {
                            $blocked[] = $this->safe($e);
                        }
                    }
                }
            }
        } else {
            foreach (Article::whereHas('currentRevision', fn ($q) => $q->where('snapshot_json->status', 'scheduled'))->with('currentRevision')->orderBy('id')->limit(100)->get() as $article) {
                try {
                    $copy = $article->currentRevision->snapshot_json;
                    if (CarbonImmutable::parse($copy['scheduled_at'])->isFuture() || ! in_array((int) $copy['article']['category_id'], $settings['category_ids'], true) || ! array_intersect(array_keys($copy['translations']), $settings['locales'])) {
                        continue;
                    }
                    $run = $this->reservePublication($article, $actor);
                    if ($run->wasRecentlyCreated) {
                        $reserved++;
                    }
                } catch (\Throwable $e) {
                    $blocked[] = $this->safe($e);
                }
            }
        }
        $advanced = 0;
        foreach (AutomationRun::whereIn('state', self::RUNNABLE)->orderBy('id')->limit(20)->get() as $run) {
            AdvanceAutomationRun::dispatch($run->id);
            $advanced++;
        }

        return ['master' => 'ON', 'reserved' => $reserved, 'advanced' => $advanced, 'blocked' => array_values(array_unique($blocked))];
    }

    public function reservePublication(Article $article, User $actor): AutomationRun
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('publish', $article);

        return DB::transaction(function () use ($article, $actor) {
            $settings = app(AutomationConfiguration::class)->current(true);
            $this->enabled($settings);
            if ($settings['mode'] !== 'approved_revisions') {
                throw new AiOperationException('APPROVED REVISION MODE REQUIRED');
            }
            $article = Article::whereKey($article->id)->lockForUpdate()->firstOrFail();
            $revision = $article->currentRevision;
            $copy = $revision?->snapshot_json ?? [];
            if (($copy['status'] ?? '') !== 'scheduled' || empty($copy['approval']['actor_id']) || empty($copy['scheduled_at']) || CarbonImmutable::parse($copy['scheduled_at'])->isFuture() || ! in_array((int) ($copy['article']['category_id'] ?? 0), $settings['category_ids'], true) || ! array_intersect(array_keys($copy['translations'] ?? []), $settings['locales'])) {
                throw new AiOperationException('NO DUE APPROVED REVISION');
            }
            $key = hash('sha256', 'publish|'.$article->id.'|'.$revision->id);
            if ($existing = AutomationRun::where('run_key', $key)->first()) {
                return $existing;
            }
            $this->capacity($settings);

            return AutomationRun::create(['run_key' => $key, 'request_token' => (string) Str::uuid(), 'mode' => 'approved_revisions', 'state' => 'publication_pending', 'actor_id' => $actor->id, 'category_id' => $copy['article']['category_id'], 'locale' => array_values(array_intersect(array_keys($copy['translations']), $settings['locales']))[0], 'configuration_json' => $settings, 'configuration_hash' => app(AutomationConfiguration::class)->fingerprint($settings), 'article_id' => $article->id, 'expected_revision_id' => $revision->id, 'revision_hash' => hash('sha256', json_encode($copy, JSON_THROW_ON_ERROR)), 'due_at' => CarbonImmutable::parse($copy['scheduled_at'])->utc(), 'history_json' => [['state' => 'publication_pending', 'at' => now()->utc()->toAtomString(), 'reason' => 'exact_human_scheduled_revision']]])->refresh();
        });
    }

    public function advance(int $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $settings = app(AutomationConfiguration::class)->current(true);
                $run = AutomationRun::whereKey($id)->lockForUpdate()->firstOrFail();
                if (! in_array($run->state, self::RUNNABLE, true)) {
                    return;
                }
                if (! $settings['enabled']) {
                    $this->transition($run, 'paused', 'MASTER OFF', ['resume_state' => $run->state]);

                    return;
                }
                if (! hash_equals($run->configuration_hash, app(AutomationConfiguration::class)->fingerprint($settings))) {
                    $this->transition($run, 'paused', 'CONFIGURATION CHANGED', ['resume_state' => $run->state]);

                    return;
                }
                $actor = User::findOrFail($run->actor_id);
                Gate::forUser($actor)->authorize('ai.manage');
                $this->activeScope($run->category_id, $run->locale);
                $config = $run->configuration_json;
                if ($run->mode === 'approved_revisions') {
                    $this->publish($run, $actor);

                    return;
                }
                Gate::forUser($actor)->authorize('create', Article::class);
                if ($run->state === 'queued') {
                    if (! $config['source_ids']) {
                        throw new AiOperationException('APPROVED SOURCES NOT CONFIGURED');
                    }
                    $research = app(ResearchService::class)->reserve(['request_token' => $run->request_token, 'topic' => $config['topic'], 'locale' => $run->locale, 'source_ids' => $config['source_ids']], $actor);
                    $this->transition($run, 'researching', null, ['research_request_id' => $research->id]);
                    if ($research->wasRecentlyCreated) {
                        DiscoverResearch::dispatch($research->id);
                    }
                } elseif ($run->state === 'researching') {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if (in_array($research->status, ['queued', 'processing'], true)) {
                        return;
                    }
                    if ($research->status !== 'completed') {
                        throw new AiOperationException('RESEARCH FAILED — EXPLICIT NEW REQUEST REQUIRED');
                    }
                    $this->transition($run, 'waiting_review', 'HUMAN CLAIM AND EVIDENCE REVIEW REQUIRED');
                } elseif (in_array($run->state, ['primary_review', 'secondary_review'], true)) {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if (! hash_equals($run->research_fingerprint, app(ResearchService::class)->fingerprint($research))) {
                        throw new AiOperationException('RESEARCH FINGERPRINT CHANGED');
                    }
                    $primary = $run->state === 'primary_review';
                    $column = $primary ? 'primary_review_run_id' : 'secondary_review_run_id';
                    if (! $run->$column) {
                        $second = AiProvider::find($config['secondary_provider_id']);
                        if (! $second || ! $second->is_active || ! app(ProviderConfiguration::class)->ready($second)) {
                            throw new AiOperationException('SECONDARY MODEL CAPABILITY NOT VERIFIED');
                        }
                        $provider = AiProvider::findOrFail($primary ? $config['provider_id'] : $config['secondary_provider_id']);
                        $context = app(ResearchReview::class)->context($research);
                        $review = app(AiEngine::class)->reserve($provider, ['request_token' => $run->request_token, 'locale' => $run->locale, 'research_context' => $context], $actor, $primary ? 'research_primary' : 'research_secondary');
                        $this->transition($run, $run->state, null, [$column => $review->id]);
                        if ($review->wasRecentlyCreated) {
                            GenerateAiRun::dispatch($review->id);
                        }

                        return;
                    }
                    $review = AiRun::findOrFail($run->$column);
                    if (in_array($review->status, ['queued', 'processing'], true)) {
                        return;
                    }
                    if ($review->status !== 'completed') {
                        $this->transition($run, 'needs_reconciliation', 'ADVISORY REVIEW FAILED; NO AUTOMATIC RETRY');

                        return;
                    }
                    $this->transition($run, $primary ? 'secondary_review' : 'waiting_adjudication', $primary ? null : 'HUMAN CLAIM-LEVEL ADJUDICATION REQUIRED');
                } elseif ($run->state === 'ready_to_generate') {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if (! hash_equals($run->research_fingerprint ?? '', app(ResearchService::class)->fingerprint($research))) {
                        throw new AiOperationException('RESEARCH FINGERPRINT CHANGED');
                    }
                    $input = app(ResearchService::class)->draftInput($research, ['request_token' => $run->request_token, 'category_id' => $run->category_id], $actor);
                    $provider = AiProvider::find($config['provider_id']);
                    if (! $provider) {
                        throw new AiOperationException('AI PROVIDER NOT CONFIGURED');
                    }
                    $ai = app(AiEngine::class)->reserve($provider, $input, $actor);
                    $reservedInput = $ai->request_payload;
                    if ($ai->research_request_id !== $research->id || ($reservedInput['research_fingerprint'] ?? '') !== $input['research_fingerprint'] || ($reservedInput['category_id'] ?? null) !== $input['category_id'] || ($reservedInput['locale'] ?? null) !== $input['locale']) {
                        throw new DomainConflictException('Request token belongs to a different AI evidence context.');
                    }
                    $this->transition($run, 'generating', null, ['ai_run_id' => $ai->id]);
                    if ($ai->wasRecentlyCreated) {
                        GenerateAiRun::dispatch($ai->id);
                    }
                } elseif ($run->state === 'generating') {
                    $ai = AiRun::findOrFail($run->ai_run_id);
                    if (in_array($ai->status, ['queued', 'processing'], true)) {
                        return;
                    }
                    if ($ai->status !== 'completed') {
                        $this->transition($run, 'needs_reconciliation', 'AI OUTCOME REQUIRES OPERATOR REVIEW');

                        return;
                    }
                    $article = app(AiEngine::class)->saveDraft($ai, $actor);
                    $this->transition($run, 'draft_ready', null, ['article_id' => $article->id, 'expected_revision_id' => $article->current_revision_id]);
                }
            });
        } catch (\Throwable $e) {
            DB::transaction(function () use ($id, $e): void {
                $run = AutomationRun::whereKey($id)->lockForUpdate()->firstOrFail();
                if (in_array($run->state, self::TERMINAL, true)) {
                    return;
                }
                $state = $e instanceof DomainConflictException ? 'stale' : ($run->ai_run_id ? 'needs_reconciliation' : 'blocked_dependencies');
                $this->transition($run, $state, $this->safe($e), ['resume_state' => $run->state]);
            });
        }
    }

    private function publish(AutomationRun $run, User $actor): void
    {
        $article = Article::whereKey($run->article_id)->lockForUpdate()->firstOrFail();
        if ($article->current_revision_id !== $run->expected_revision_id) {
            throw new DomainConflictException('The approved revision changed.');
        }
        $copy = $article->currentRevision->snapshot_json;
        if (! hash_equals($run->revision_hash, hash('sha256', json_encode($copy, JSON_THROW_ON_ERROR)))) {
            throw new DomainConflictException('Approved revision content changed.');
        }
        if (! app(AutomationConfiguration::class)->publicationAllowed()) {
            $this->transition($run, 'waiting_activation', 'PRODUCTION AUTOMATED PUBLICATION NOT AUTHORIZED', ['resume_state' => 'publication_pending']);

            return;
        }
        foreach (['approval' => 'articles.publish', 'verification_report' => 'articles.verify'] as $key => $permission) {
            $reviewer = User::find($copy[$key][$key === 'approval' ? 'actor_id' : 'reviewer_id'] ?? 0);
            if (! $reviewer || ! Gate::forUser($reviewer)->allows($permission)) {
                throw new AiOperationException('EDITORIAL REVIEW AUTHORIZATION INVALID');
            }
        }
        $article = app(ArticleCmsService::class)->action($article, 'publish', ['revision_id' => $run->expected_revision_id, 'notes' => 'Previously approved exact revision; isolated automation publication.'], $actor);
        $this->transition($run, 'published');
    }

    public function control(AutomationRun $record, string $action, int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        DB::transaction(function () use ($record, $action, $version, $actor): void {
            $settings = app(AutomationConfiguration::class)->current(true);
            $run = AutomationRun::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($run->lock_version !== $version) {
                throw new DomainConflictException('Automation run changed. Reload before continuing.');
            }
            if (in_array($run->state, self::TERMINAL, true)) {
                throw new DomainConflictException('This automation run is finished.');
            }
            if ($action === 'cancel') {
                if ($run->research_request_id) {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if ($research->status === 'processing') {
                        throw new AiOperationException('RESEARCH IN FLIGHT — CANNOT CANCEL');
                    }
                    if ($research->status === 'queued') {
                        app(ResearchService::class)->cancel($research, $research->lock_version, $actor);
                    }
                }
                if ($run->ai_run_id) {
                    $ai = AiRun::whereKey($run->ai_run_id)->lockForUpdate()->firstOrFail();
                    if ($ai->status === 'processing') {
                        throw new AiOperationException('AI REQUEST IN FLIGHT — CANNOT CANCEL');
                    }
                    if ($ai->status === 'queued') {
                        $ai->update(['status' => 'cancelled', 'finished_at' => now()]);
                    }
                }
                foreach (['primary_review_run_id', 'secondary_review_run_id'] as $field) {
                    if (! $run->$field) {
                        continue;
                    }
                    $review = AiRun::whereKey($run->$field)->lockForUpdate()->firstOrFail();
                    if ($review->status === 'processing') {
                        throw new AiOperationException('AI REVIEW IN FLIGHT — CANNOT CANCEL');
                    }
                    if ($review->status === 'queued') {
                        $review->update(['status' => 'cancelled', 'finished_at' => now()]);
                    }
                }
                $this->transition($run, 'cancelled', 'CANCELLED BY AUTHORIZED OPERATOR');
            } elseif ($action === 'resume') {
                $this->enabled($settings);
                if (! hash_equals($run->configuration_hash, app(AutomationConfiguration::class)->fingerprint($settings))) {
                    throw new AiOperationException('CONFIGURATION CHANGED — CREATE A NEW RUN');
                }
                if ($run->state === 'needs_reconciliation') {
                    throw new AiOperationException('VERIFY CHILD OUTCOME; NO AUTOMATIC EXPENSIVE RETRY');
                }
                if ($run->state === 'waiting_review') {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if (app(ResearchService::class)->decision($research) !== 'ready_for_editorial') {
                        throw new AiOperationException('HUMAN RESEARCH REVIEW NOT READY');
                    }
                    if (($run->configuration_json['review_policy'] ?? 'human_only') === 'primary_secondary') {
                        $context = $research->editorial_context ?? [];
                        $context['multi_ai_required'] = true;
                        $research->update(['editorial_context' => $context, 'lock_version' => $research->lock_version + 1]);
                        $this->transition($run, 'primary_review', null, ['research_fingerprint' => app(ResearchService::class)->fingerprint($research)]);
                    } else {
                        $this->transition($run, 'ready_to_generate', null, ['research_fingerprint' => app(ResearchService::class)->fingerprint($research)]);
                    }
                } elseif ($run->state === 'waiting_adjudication') {
                    $research = ResearchRequest::findOrFail($run->research_request_id);
                    if (! app(ResearchReview::class)->adjudicated($research) || app(ResearchService::class)->decision($research) !== 'ready_for_editorial') {
                        throw new AiOperationException('HUMAN AI-REVIEW ADJUDICATION NOT READY');
                    }
                    $this->transition($run, 'ready_to_generate', null, ['research_fingerprint' => app(ResearchService::class)->fingerprint($research)]);
                } elseif (in_array($run->state, ['paused', 'blocked_dependencies', 'waiting_activation'], true)) {
                    $this->transition($run, $run->resume_state ?: 'queued');
                } else {
                    throw new DomainConflictException('This run is not waiting for resumption.');
                }
                if ($run->state === 'researching' && $run->research_request_id && ResearchRequest::findOrFail($run->research_request_id)->status === 'queued') {
                    DiscoverResearch::dispatch($run->research_request_id);
                }
                if ($run->state === 'generating' && $run->ai_run_id && AiRun::findOrFail($run->ai_run_id)->status === 'queued') {
                    GenerateAiRun::dispatch($run->ai_run_id);
                }
                foreach (['primary_review' => 'primary_review_run_id', 'secondary_review' => 'secondary_review_run_id'] as $state => $column) {
                    if ($run->state === $state && $run->$column && AiRun::findOrFail($run->$column)->status === 'queued') {
                        GenerateAiRun::dispatch($run->$column);
                    }
                }
            } elseif ($action === 'reconcile') {
                $this->enabled($settings);
                $resume = in_array($run->resume_state, ['primary_review', 'secondary_review'], true) ? $run->resume_state : 'generating';
                $childColumn = match ($resume) {
                    'primary_review' => 'primary_review_run_id', 'secondary_review' => 'secondary_review_run_id', default => 'ai_run_id'
                };
                if ($run->state !== 'needs_reconciliation' || ! $run->$childColumn || AiRun::findOrFail($run->$childColumn)->status !== 'completed' || ! hash_equals($run->configuration_hash, app(AutomationConfiguration::class)->fingerprint($settings))) {
                    throw new AiOperationException('NO CONFIRMED COMPLETED CHILD TO RECONCILE');
                }
                $this->transition($run, $resume, 'COMPLETED CHILD CONFIRMED; NO NEW PROVIDER REQUEST');
            } elseif ($action !== 'advance' || ! in_array($run->state, self::RUNNABLE, true)) {
                throw new DomainConflictException('No runnable safe stage.');
            }
            app(AuditLogService::class)->record('automation.'.$action, 'automation_run', $run->id, ['state' => $run->state], $actor->id);
            if ($action !== 'cancel') {
                AdvanceAutomationRun::dispatch($run->id);
            }
        });
    }

    private function transition(AutomationRun $run, string $state, ?string $reason = null, array $extra = []): void
    {
        $history = $run->history_json;
        $history[] = ['state' => $state, 'at' => now()->utc()->toAtomString(), 'reason' => $reason];
        $run->update($extra + ['state' => $state, 'error_category' => $reason, 'history_json' => array_slice($history, -100), 'lock_version' => $run->lock_version + 1, 'finished_at' => in_array($state, self::TERMINAL, true) ? now() : null]);
    }

    public function workerFailed(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $run = AutomationRun::whereKey($id)->lockForUpdate()->first();
            if ($run && ! in_array($run->state, self::TERMINAL, true)) {
                $this->transition($run, 'needs_reconciliation', 'WORKER FAILED — REVIEW CHILD OUTCOME', ['resume_state' => $run->state === 'needs_reconciliation' ? $run->resume_state : $run->state]);
            }
        });
    }

    public function childPermitted(string $kind, int $id): bool
    {
        $run = $kind === 'research' ? AutomationRun::where('research_request_id', $id)->first() : AutomationRun::where(fn ($q) => $q->where('ai_run_id', $id)->orWhere('primary_review_run_id', $id)->orWhere('secondary_review_run_id', $id))->first();
        if (! $run) {
            return true;
        }
        $settings = app(AutomationConfiguration::class)->current();

        return $settings['enabled'] && in_array($run->state, ['researching', 'generating', 'primary_review', 'secondary_review'], true) && hash_equals($run->configuration_hash, app(AutomationConfiguration::class)->fingerprint($settings));
    }

    private function safe(\Throwable $e): string
    {
        return $e instanceof AiOperationException ? $e->category : ($e instanceof DomainConflictException ? 'EXACT REVISION OR STATE CONFLICT' : ($e instanceof AuthorizationException ? 'ACTOR PERMISSION REVOKED' : 'AUTOMATION STEP FAILED — REVIEW REQUIRED'));
    }
}
