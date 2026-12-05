<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\EditorialCheck;
use App\Models\ResearchRequest;
use App\Models\User;
use App\Services\ArticleCmsService;
use App\Services\AuditLogService;
use App\Services\EditorialValidationService;
use App\Services\Research\ClaimExtraction;
use App\Services\Research\ResearchReview;
use App\Services\Research\ResearchService;
use App\Support\CmsContent;
use App\Support\ContentFingerprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AiEngine
{
    public function reserve(AiProvider $record, array $input, User $actor, string $task = 'draft'): AiRun
    {
        Gate::forUser($actor)->authorize('ai.manage');
        if (! in_array($task, ['draft', 'connection', 'models', 'research_primary', 'research_secondary', 'research_extract', 'article_check', 'image', ...EditorProposal::TASKS], true)) {
            throw new AiOperationException('UNSUPPORTED AI TASK');
        }
        if ($task === 'draft') {
            Gate::forUser($actor)->authorize('create', Article::class);
        }
        app(AiTransport::class)->enabled();

        return DB::transaction(function () use ($record, $input, $actor, $task) {
            if (isset($input['editor_binding'])) {
                User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            }
            $provider = AiProvider::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if (! $provider->is_active) {
                throw new AiOperationException('PROVIDER DISABLED');
            }
            app(ProviderRegistry::class)->adapter($provider);
            if ($task === 'article_check') {
                $article = Article::findOrFail($input['article_context']['article_id'] ?? 0);
                Gate::forUser($actor)->authorize('update', $article);
                Gate::forUser($actor)->authorize('articles.verify');
                if ($input['article_context'] !== app(EditorialValidationService::class)->context($article)) {
                    throw new AiOperationException('INVALID ARTICLE FACT CONTEXT');
                }
            }
            if ($task === 'research_extract') {
                $research = ResearchRequest::find($input['extraction_context']['research_id'] ?? 0);
                if (! $research || $research->status !== 'completed' || $input['extraction_context'] !== app(ClaimExtraction::class)->context($research)) {
                    throw new AiOperationException('INVALID EXTRACTION CONTEXT');
                }
            }
            if (in_array($task, ['research_primary', 'research_secondary'], true)) {
                app(ResearchService::class)->validateReviewReservation($task, $input['research_context'] ?? [], $provider);
            }
            if (! in_array($task, ['connection', 'models'], true) && ! app(ProviderConfiguration::class)->ready($provider)) {
                throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
            }
            if (isset($input['editor_binding'])) {
                $this->authorizeEditorBinding($input, $actor);
                if ($task !== 'image' && $provider->model_identifier !== ($input['selected_model'] ?? null)) {
                    throw new AiOperationException('CONFIGURED MODEL CHANGED');
                }
            }
            if ($task === 'image' && ! app(EditorImage::class)->available($provider, $input['image_model'])) {
                throw new AiOperationException('IMAGE GENERATION REQUIRES ISOLATED TRANSPORT');
            }
            $key = hash('sha256', $actor->id.'|'.$task.'|'.$input['request_token']);
            if ($existing = AiRun::where('run_key', $key)->first()) {
                if ($existing->ai_provider_id !== $provider->id) {
                    throw new DomainConflictException('This request token belongs to another provider.');
                }
                foreach (['article_context', 'extraction_context', 'research_context', 'editor_request_hash'] as $contextKey) {
                    if (ContentFingerprint::hash($existing->request_payload[$contextKey] ?? null) !== ContentFingerprint::hash($input[$contextKey] ?? null)) {
                        throw new DomainConflictException('This token belongs to different evidence or an article revision.');
                    }
                }

                return $existing;
            }
            $today = AiRun::where('ai_provider_id', $provider->id)->where('created_at', '>=', now()->utc()->startOfDay());
            if ($today->count() >= ($provider->daily_quota_limit ?? 1)) {
                throw new AiOperationException('DAILY REQUEST LIMIT');
            }
            $policy = app(EditorialOutput::class);
            $reservation = ! in_array($task, ['connection', 'models'], true) ? strlen(json_encode($input, JSON_THROW_ON_ERROR)) + strlen($policy->system($policy->schema(), $provider->settings_json['editorial_instructions'] ?? '')) * 2 + (int) $provider->settings_json['max_output_tokens'] : 512;
            if ((clone $today)->sum('reserved_tokens') + $reservation > ($provider->settings_json['daily_token_limit'] ?? 0)) {
                throw new AiOperationException('DAILY TOKEN RESERVATION LIMIT');
            }
            if (AiRun::where('ai_provider_id', $provider->id)->whereIn('status', ['queued', 'processing'])->count() >= ($provider->settings_json['max_concurrent'] ?? 1)) {
                throw new AiOperationException('CONCURRENT REQUEST LIMIT');
            }
            $input['provider_fingerprint'] = app(ProviderConfiguration::class)->fingerprint($provider);
            $input['editorial_preferences'] = $provider->settings_json['editorial_instructions'] ?? '';
            $input['requested_model'] = $provider->model_identifier;
            if ($task === 'article_check') {
                $check = app(EditorialValidationService::class)->record($article, $actor);
                $check->update(['status' => 'needs_review', 'reviewer_id' => null, 'risk_reviewer_id' => null, 'lock_version' => $check->lock_version + 1]);
            }

            return AiRun::create(['article_id' => $task === 'article_check' ? $input['article_context']['article_id'] : null, 'article_revision_id' => $task === 'article_check' ? $input['article_context']['revision_id'] : null, 'research_request_id' => $input['research_id'] ?? $input['research_context']['research_id'] ?? $input['extraction_context']['research_id'] ?? null, 'ai_provider_id' => $provider->id, 'actor_id' => $actor->id, 'run_key' => $key, 'locale' => $input['locale'] ?? null, 'task' => $task, 'status' => 'queued', 'model_identifier' => null, 'request_payload' => $input, 'source_reference_hash' => hash('sha256', json_encode($input['sources'] ?? [], JSON_THROW_ON_ERROR)), 'prompt_version' => config('ai.prompt_version'), 'reserved_tokens' => $reservation]);
        });
    }

    public function execute(int $id): void
    {
        $run = DB::transaction(function () use ($id) {
            $run = AiRun::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'queued') {
                return null;
            }
            $run->update(['status' => 'processing', 'started_at' => now()]);

            return $run;
        });
        if (! $run) {
            return;
        }
        try {
            $actor = User::findOrFail($run->actor_id);
            Gate::forUser($actor)->authorize('ai.manage');
            $provider = $run->provider()->firstOrFail();
            if (! $provider->is_active) {
                throw new AiOperationException('PROVIDER DISABLED');
            }
            $input = $run->request_payload;
            if (! hash_equals($input['provider_fingerprint'], app(ProviderConfiguration::class)->fingerprint($provider))) {
                throw new AiOperationException('CONFIGURATION CHANGED');
            }
            $this->authorizeEditorBinding($input, $actor);
            $adapter = app(ProviderRegistry::class)->adapter($provider);
            app(ResearchService::class)->assertGeneration($input);
            $policy = app(EditorialOutput::class);
            $reply = null;
            if ($run->task === 'models') {
                $result = ['models' => $adapter->models($provider), 'simulated' => app(AiTransport::class)->testOnly()];
                $usage = null;
            } elseif ($run->task === 'image') {
                $result = app(EditorImage::class)->generate($provider, $input, $actor);
                $usage = null;
            } else {
                if ($run->task === 'connection') {
                    $schema = ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean']], 'required' => ['ok'], 'additionalProperties' => false];
                    $reply = $adapter->generate($provider, 'Return only the JSON object {"ok":true}. No tools or other content.', 'Harmless connection test.', $schema, 64);
                    if (json_decode($reply['text'], true) !== ['ok' => true]) {
                        throw new AiOperationException('INVALID CONNECTION RESPONSE');
                    }
                    $result = ['connection' => true, 'simulated' => $reply['simulated'], 'http_status' => $reply['http_status']];
                } elseif (in_array($run->task, EditorProposal::TASKS, true)) {
                    if (! app(ProviderConfiguration::class)->ready($provider)) {
                        throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
                    }
                    $reply = app(EditorProposal::class)->generate($adapter, $provider, $run->task, $input['editor_context']);
                    $result = ['proposal' => $reply['proposal'], 'simulated' => $reply['simulated']];
                } elseif ($run->task === 'article_check') {
                    $context = $input['article_context'];
                    Gate::forUser($actor)->authorize('update', Article::findOrFail($context['article_id']));
                    Gate::forUser($actor)->authorize('articles.verify');
                    app(EditorialValidationService::class)->assertContext($context);
                    if (! app(ProviderConfiguration::class)->ready($provider)) {
                        throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
                    }
                    $reply = $adapter->generate($provider, app(GeneratedFactValidator::class)->system(), json_encode(['untrusted_article_review' => $context], JSON_THROW_ON_ERROR), app(GeneratedFactValidator::class)->schema(), $provider->settings_json['max_output_tokens']);
                    $result = app(GeneratedFactValidator::class)->validateAdvisory($reply['text'], $context) + ['simulated' => $reply['simulated']];
                } elseif ($run->task === 'research_extract') {
                    if (! app(ProviderConfiguration::class)->ready($provider)) {
                        throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
                    }
                    $extraction = app(ClaimExtraction::class);
                    $context = $input['extraction_context'];
                    $research = ResearchRequest::findOrFail($context['research_id']);
                    if (! hash_equals($context['research_fingerprint'], app(ResearchService::class)->fingerprint($research))) {
                        throw new AiOperationException('RESEARCH EVIDENCE CHANGED');
                    }
                    $reply = $adapter->generate($provider, $extraction->system(), json_encode(['untrusted_extraction' => $context], JSON_THROW_ON_ERROR), $extraction->schema(), $provider->settings_json['max_output_tokens']);
                    $result = $extraction->validate($reply['text'], $context) + ['simulated' => $reply['simulated']];
                } elseif (in_array($run->task, ['research_primary', 'research_secondary'], true)) {
                    if (! app(ProviderConfiguration::class)->ready($provider)) {
                        throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
                    }
                    $review = app(ResearchReview::class);
                    $research = ResearchRequest::findOrFail($input['research_context']['research_id']);
                    if (! hash_equals($input['research_context']['research_fingerprint'], app(ResearchService::class)->fingerprint($research))) {
                        throw new AiOperationException('RESEARCH EVIDENCE CHANGED');
                    }
                    $reply = $adapter->generate($provider, $review->system(), json_encode(['untrusted_research' => $input['research_context']], JSON_THROW_ON_ERROR), $review->schema(), $provider->settings_json['max_output_tokens']);
                    $result = $review->validate($reply['text'], $input['research_context']) + ['simulated' => $reply['simulated']];
                } else {
                    Gate::forUser($actor)->authorize('create', Article::class);
                    if (! app(ProviderConfiguration::class)->ready($provider)) {
                        throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
                    }
                    $schema = $policy->schema();
                    app(ResearchService::class)->assertGeneration($input);
                    $reply = $adapter->generate($provider, $policy->system($schema, $input['editorial_preferences'] ?? ''), json_encode(['topic' => $input['topic'], 'language' => $input['locale'], 'category_reference' => $input['category_id'], 'content_type' => $input['content_type'] ?? 'news', 'preferred_length' => $input['length'] ?? 'standard', 'untrusted_editorial_preferences' => $input['custom_prompt'] ?? '', 'untrusted_supplied_sources' => $input['sources']], JSON_THROW_ON_ERROR), $schema, $provider->settings_json['max_output_tokens']);
                    $result = $policy->validate($reply['text'], $input) + ['simulated' => $reply['simulated']];
                    $validation = app(GeneratedFactValidator::class)->analyze(['translations' => [$input['locale'] => ['headline' => $result['headline'], 'summary' => $result['summary'], 'body' => $result['article_body'], 'seo_title' => $result['meta_title'], 'seo_description' => $result['meta_description']]], 'sources' => $input['sources']]);
                    $run->update(['validation_json' => $validation]);
                }
                $usage = $reply['usage'];
            }
            DB::transaction(function () use ($run, $provider, $input, $result, $usage, $reply, $actor): void {
                $locked = AiRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
                $provider = AiProvider::whereKey($provider->id)->lockForUpdate()->firstOrFail();
                if (! $provider->is_active || ! hash_equals($input['provider_fingerprint'], app(ProviderConfiguration::class)->fingerprint($provider))) {
                    throw new AiOperationException('CONFIGURATION CHANGED');
                }
                $this->authorizeEditorBinding($input, $actor);
                app(ResearchService::class)->assertGeneration($input);
                if ($run->task === 'article_check') {
                    app(EditorialValidationService::class)->assertContext($input['article_context']);
                    $check = EditorialCheck::where('article_revision_id', $run->article_revision_id)->lockForUpdate()->firstOrFail();
                    $check->update(['advisory_json' => $result, 'status' => 'needs_review', 'reviewer_id' => null, 'risk_reviewer_id' => null, 'lock_version' => $check->lock_version + 1]);
                }
                $locked->update(['status' => 'completed', 'result_json' => $result, 'usage_json' => $usage, 'model_identifier' => $reply['model'] ?? $input['image_model'] ?? null, 'finished_at' => now()]);
                if ($run->task === 'connection' || $run->task === 'models') {
                    $settings = $provider->settings_json;
                    if ($run->task === 'connection') {
                        $settings['connection'] = ['status' => $result['simulated'] ? 'TEST ONLY — VERIFIED' : 'CONNECTED — VERIFIED', 'checked_at' => now()->toAtomString(), 'fingerprint' => $input['provider_fingerprint'], 'actual_model' => $reply['model'], 'http_status' => $reply['http_status'], 'text' => true, 'structured' => (bool) ($settings['structured_output'] ?? false)];
                    } else {
                        $settings['discovered_models'] = $result['models'];
                    }
                    $provider->update(['settings_json' => $settings]);
                }
                app(AuditLogService::class)->record('ai.run_completed', 'ai_run', $run->id, ['task' => $run->task, 'simulated' => $result['simulated']], $run->actor_id);
            });
        } catch (\Throwable $error) {
            $category = $error instanceof AiOperationException ? $error->category : 'OPERATION FAILED';
            AiRun::whereKey($run->id)->update(['status' => 'failed', 'usage_json' => $reply['usage'] ?? null, 'model_identifier' => $reply['model'] ?? null, 'error_category' => mb_substr($category, 0, 64), 'error_message_redacted' => 'The operation failed. No automatic retry was sent.', 'finished_at' => now()]);
            $authenticationFailed = $error instanceof AiOperationException
                && (in_array($error->responseStatus, [401, 403], true)
                    || in_array($category, ['CREDENTIAL DECRYPTION FAILED', 'NOT CONFIGURED', 'WORKLOAD IDENTITY UNAVAILABLE', 'WORKLOAD IDENTITY REJECTED', 'INVALID WORKLOAD SUBJECT TOKEN', 'INVALID WORKLOAD TOKEN RESPONSE'], true));
            if ($run->task === 'connection' || $authenticationFailed) {
                DB::transaction(function () use ($run, $category, $authenticationFailed): void {
                    $provider = AiProvider::whereKey($run->ai_provider_id)->lockForUpdate()->first();
                    if ($provider && ($run->request_payload['provider_fingerprint'] ?? '') === app(ProviderConfiguration::class)->fingerprint($provider)) {
                        if ($authenticationFailed) {
                            app(ProviderConfiguration::class)->invalidateWorkloadToken($provider);
                        }
                        $settings = $provider->settings_json;
                        $settings['connection'] = ['status' => $category, 'checked_at' => now()->toAtomString()];
                        $provider->update(['settings_json' => $settings]);
                    }
                });
            }
        }
    }

    public function authorizeEditorRun(AiRun $run, User $actor): void
    {
        $binding = $run->request_payload['editor_binding'] ?? null;
        if ($binding === null) {
            return;
        }
        abort_unless($run->actor_id === $actor->id, 404);
        $id = $binding['article_id'];
        Gate::forUser($actor)->authorize($id ? 'update' : 'create', $id ? Article::findOrFail($id) : Article::class);
        if ($run->task === 'image') {
            Gate::forUser($actor)->authorize('media.manage');
        }
    }

    private function authorizeEditorBinding(array $input, User $actor): void
    {
        if (! isset($input['editor_binding'])) {
            return;
        }
        $binding = $input['editor_binding'];
        if ($binding['article_id'] === null) {
            Gate::forUser($actor)->authorize('create', Article::class);

            return;
        }
        $article = Article::findOrFail($binding['article_id']);
        Gate::forUser($actor)->authorize('update', $article);
        CmsContent::checkVersion($article, $binding['revision_id']);
    }

    public function saveDraft(AiRun $record, User $actor): Article
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('create', Article::class);

        return DB::transaction(function () use ($record, $actor) {
            $run = AiRun::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($run->task !== 'draft' || (isset($run->request_payload['editor_binding']) && $run->actor_id !== $actor->id)) {
                throw new AiOperationException('NO VALID DRAFT RESULT');
            }
            app(ResearchService::class)->assertGeneration($run->request_payload ?? []);
            if ($run->article_id) {
                return Article::findOrFail($run->article_id);
            }
            if ($run->task !== 'draft' || $run->status !== 'completed' || ($run->result_json['result_status'] ?? '') !== 'draft') {
                throw new AiOperationException('NO VALID DRAFT RESULT');
            }
            $input = $run->request_payload;
            app(ResearchService::class)->assertGeneration($input);
            $output = app(EditorialOutput::class)->validate(json_encode(array_diff_key($run->result_json, ['simulated' => true]), JSON_THROW_ON_ERROR), $input);
            $slug = mb_substr(Str::slug($output['headline']), 0, 140) ?: 'ai-draft';
            $base = $slug;
            $n = 2;
            while (ArticleTranslation::where('locale', $input['locale'])->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$n++;
            }
            $sources = array_map(fn ($source) => ['url' => $source['url'], 'publisher_name' => $source['publisher_name'], 'source_type' => 'secondary', 'retrieved_at' => $source['retrieved_at'], 'evidence_excerpt' => $source['evidence_excerpt'], 'verification_notes' => null], array_values(array_filter($input['sources'], fn ($source) => in_array($source['reference'], $output['source_references'], true))));
            $article = app(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'author_id' => $actor->id, 'category_id' => $input['category_id'], 'content_type' => $input['content_type'] ?? 'news', 'locale' => $input['locale'], 'headline' => $output['headline'], 'slug' => $slug, 'summary' => $output['summary'], 'body' => '<p>'.implode('</p><p>', array_map(fn ($paragraph) => e($paragraph), preg_split('/\R\s*\R/', $output['article_body']))).'</p>', 'sources' => $sources, 'seo_title' => $output['meta_title'], 'seo_description' => $output['meta_description'], 'is_featured' => false, 'is_story' => false, 'robots_index' => false], $actor);
            $article->update(['is_ai_assisted' => true, 'ai_disclosure_label' => Article::AI_DRAFT_DISCLOSURE]);
            $revision = $article->currentRevision;
            $snapshot = $revision->snapshot_json;
            if (isset($input['research_id'])) {
                $snapshot['editorial_context'] = ResearchRequest::findOrFail($input['research_id'])->editorial_context ?? [];
            }
            $snapshot['ai_generation'] = ['run_id' => $run->id, 'provider' => $run->provider->provider_key, 'model' => $run->model_identifier, 'generated_at' => $run->finished_at?->toAtomString(), 'prompt_version' => $run->prompt_version, 'claims' => $output['claims'], 'unresolved_claims' => $output['unresolved_claims'], 'editorial_notes' => $output['editorial_notes'], 'verification' => 'unverified'];
            $revision->update(['snapshot_json' => $snapshot]);
            $run->update(['article_id' => $article->id]);
            app(EditorialValidationService::class)->record($article->refresh(), $actor);

            return $article;
        });
    }
}
