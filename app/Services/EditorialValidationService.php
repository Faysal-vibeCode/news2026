<?php

namespace App\Services;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\EditorialCheck;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\GeneratedFactValidator;
use App\Services\Research\DuplicateDetector;
use App\Support\ContentFingerprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditorialValidationService
{
    public function hash(array $copy): string
    {
        return ContentFingerprint::hash(['article' => $copy['article'] ?? [], 'translations' => $copy['translations'] ?? [], 'sources' => $copy['sources'] ?? [], 'editorial_context' => $copy['editorial_context'] ?? [], 'ai_generation' => $copy['ai_generation'] ?? []]);
    }

    public function analyze(Article $article, ?array $copy = null): array
    {
        $copy ??= app(ArticleCmsService::class)->workingCopy($article);

        return app(GeneratedFactValidator::class)->analyze($copy) + ['content_hash' => $this->hash($copy), 'duplicates' => app(DuplicateDetector::class)->inspect($copy, $article->id)];
    }

    public function context(Article $article): array
    {
        $copy = app(ArticleCmsService::class)->workingCopy($article);
        $report = $this->analyze($article, $copy);
        $sources = array_map(fn ($source, $i) => ['reference' => 'S'.($i + 1), 'url' => $source['url'], 'publisher_name' => $source['publisher_name'], 'excerpt' => $source['evidence_excerpt'] ?? ''], $copy['sources'] ?? [], array_keys($copy['sources'] ?? []));
        $context = ['article_id' => $article->id, 'revision_id' => $article->current_revision_id, 'content_hash' => $report['content_hash'], 'claims' => $report['claims'], 'sources' => $sources];
        if (count($sources) > 8 || strlen(json_encode($context, JSON_THROW_ON_ERROR)) > 98304) {
            throw new AiOperationException('ARTICLE FACT REVIEW INPUT LIMIT');
        }

        return $context;
    }

    public function assertContext(array $context): void
    {
        $article = Article::whereKey($context['article_id'])->when(DB::transactionLevel() > 0, fn ($q) => $q->lockForUpdate())->firstOrFail();
        if ($article->current_revision_id !== $context['revision_id'] || ! hash_equals($context['content_hash'], $this->hash(app(ArticleCmsService::class)->workingCopy($article)))) {
            throw new DomainConflictException('The exact article revision changed during advisory review.');
        }
    }

    public function record(Article $article, User $actor): EditorialCheck
    {
        Gate::forUser($actor)->authorize('update', $article);

        return DB::transaction(function () use ($article) {
            $article = Article::whereKey($article->id)->lockForUpdate()->firstOrFail();
            $report = $this->analyze($article);
            $existing = EditorialCheck::where('article_revision_id', $article->current_revision_id)->lockForUpdate()->first();
            if ($existing && hash_equals($existing->content_hash, $report['content_hash']) && ContentFingerprint::hash($existing->report_json['duplicates']) === ContentFingerprint::hash($report['duplicates'])) {
                return $existing;
            }
            $data = ['article_id' => $article->id, 'article_revision_id' => $article->current_revision_id, 'content_hash' => $report['content_hash'], 'report_json' => $report, 'assessments_json' => null, 'advisory_json' => null, 'reviewer_id' => null, 'risk_reviewer_id' => null, 'review_notes' => null, 'risk_notes' => null, 'status' => 'needs_review'];
            if ($existing) {
                $existing->fill($data);
                $existing->lock_version++;
                $existing->save();

                return $existing;
            }

            return EditorialCheck::create($data)->refresh();
        });
    }

    public function assess(Article $article, int $version, array $assessments, array $duplicates, string $notes, User $actor): EditorialCheck
    {
        Gate::forUser($actor)->authorize('update', $article);
        Gate::forUser($actor)->authorize('articles.verify');

        return DB::transaction(function () use ($article, $version, $assessments, $duplicates, $notes, $actor) {
            $article = Article::whereKey($article->id)->lockForUpdate()->firstOrFail();
            $check = EditorialCheck::where('article_revision_id', $article->current_revision_id)->lockForUpdate()->firstOrFail();
            $copy = app(ArticleCmsService::class)->workingCopy($article);
            if ($check->lock_version !== $version || ! hash_equals($check->content_hash, $this->hash($copy))) {
                throw new DomainConflictException('Exact article content changed. Analyze the current revision again.');
            }
            $expected = array_column($check->report_json['claims'], 'key');
            if (array_diff($expected, array_keys($assessments)) || array_diff(array_keys($assessments), $expected)) {
                throw ValidationException::withMessages(['claims' => 'Assess every extracted material segment, including metadata and translations.']);
            }
            $approved = ! empty($expected) && empty($check->report_json['issues']);
            foreach ($check->report_json['claims'] as $claim) {
                $item = $assessments[$claim['key']];
                $source = preg_match('/^S([1-9][0-9]?)$/D', $item['source_reference'] ?? '', $m) ? ($copy['sources'][(int) $m[1] - 1] ?? null) : null;
                if (($item['decision'] ?? '') !== 'supported') {
                    $approved = false;

                    continue;
                }
                if (! $source || empty($item['quote']) || ! str_contains($source['evidence_excerpt'] ?? '', $item['quote']) || empty(trim($item['notes'] ?? ''))) {
                    throw ValidationException::withMessages(['claims' => 'Support needs an exact source quotation and actual human findings.']);
                }
                if (app(GeneratedFactValidator::class)->compare($claim['text'], $item['quote'])['decision'] === 'blocked') {
                    throw ValidationException::withMessages(['claims' => 'A quotation, number, date or certainty statement remains unsupported by the selected evidence. Correct the article/evidence first.']);
                }
                foreach ($check->advisory_json['reviews'] ?? [] as $opinion) {
                    if ($opinion['claim_key'] === $claim['key'] && $opinion['verdict'] !== 'supports' && ($item['advisory_disagreement_resolved'] ?? '') !== 'yes') {
                        throw ValidationException::withMessages(['claims' => 'Record explicit evidence-based resolution of the advisory disagreement.']);
                    }
                }
            }
            foreach ($check->report_json['duplicates'] as $candidate) {
                $resolution = $duplicates[(string) $candidate['article_id']] ?? [];
                if ($candidate['classification'] === 'exact_duplicate' || ($resolution['decision'] ?? '') !== 'distinct_or_follow_up' || empty(trim($resolution['notes'] ?? ''))) {
                    $approved = false;
                }
            }
            $check->update(['assessments_json' => ['claims' => $assessments, 'duplicates' => $duplicates], 'reviewer_id' => $actor->id, 'review_notes' => $notes, 'risk_reviewer_id' => null, 'risk_notes' => null, 'status' => $approved ? 'reviewed' : 'unresolved', 'lock_version' => $check->lock_version + 1]);
            app(AuditLogService::class)->record('editorial.claims_assessed', 'editorial_check', $check->id, ['status' => $check->status, 'content_hash' => $check->content_hash, 'assessments' => $check->assessments_json, 'notes' => $notes, 'version' => $check->lock_version], $actor->id);

            return $check;
        });
    }

    public function riskEndorsement(Article $article, int $version, string $notes, User $actor): void
    {
        Gate::forUser($actor)->authorize('articles.verify');
        Gate::forUser($actor)->authorize('publish', $article);
        DB::transaction(function () use ($article, $version, $notes, $actor): void {
            $article = Article::whereKey($article->id)->lockForUpdate()->firstOrFail();
            $check = EditorialCheck::where('article_revision_id', $article->current_revision_id)->lockForUpdate()->firstOrFail();
            if ($check->lock_version !== $version || ! hash_equals($check->content_hash, $this->hash(app(ArticleCmsService::class)->workingCopy($article)))) {
                throw new DomainConflictException('Risk assessment revision changed.');
            }
            if ($check->status !== 'reviewed' || $check->reviewer_id === $actor->id) {
                throw new AiOperationException('HIGH RISK NEEDS A DISTINCT AUTHORIZED HUMAN REVIEWER');
            }
            $check->update(['risk_reviewer_id' => $actor->id, 'risk_notes' => $notes, 'lock_version' => $check->lock_version + 1]);
            app(AuditLogService::class)->record('editorial.risk_endorsed', 'editorial_check', $check->id, ['content_hash' => $check->content_hash, 'notes' => $notes, 'version' => $check->lock_version], $actor->id);
        });
    }

    public function guard(Article $article, array $copy, bool $publishing = false): void
    {
        if (AiRun::where('article_revision_id', $article->current_revision_id)->where('task', 'article_check')->whereIn('status', ['queued', 'processing'])->exists()) {
            throw ValidationException::withMessages(['verification' => 'The requested exact-revision advisory is still pending.']);
        }
        if ($publishing) {
            Setting::insertOrIgnore(['key' => 'editorial.publication_lock', 'scope_key' => 'global', 'group' => 'editorial', 'value_type' => 'string', 'value' => 'lock', 'is_public' => false, 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()]);
            Setting::where('key', 'editorial.publication_lock')->where('scope_key', 'global')->lockForUpdate()->first();
        }
        $risk = app(GeneratedFactValidator::class)->risk($copy);
        $duplicates = app(DuplicateDetector::class)->inspect($copy, $article->id);
        if (! $article->is_ai_assisted && ! $risk && ! $duplicates) {
            return;
        }
        $check = EditorialCheck::where('article_revision_id', $article->current_revision_id)->first();
        if (! $check || ! hash_equals($check->content_hash, $this->hash($copy)) || $check->status !== 'reviewed' || ! $check->reviewer_id || ! Gate::forUser(User::findOrFail($check->reviewer_id))->allows('articles.verify')) {
            throw ValidationException::withMessages(['verification' => 'Complete claim-level factual and duplicate review for this exact revision.']);
        }
        if (ContentFingerprint::hash($check->report_json['duplicates']) !== ContentFingerprint::hash($duplicates)) {
            throw ValidationException::withMessages(['verification' => 'Duplicate candidates changed. Analyze and review again.']);
        }
        foreach ($duplicates as $candidate) {
            if ($candidate['classification'] === 'exact_duplicate') {
                throw ValidationException::withMessages(['verification' => 'Exact duplicate article cannot be published as another story.']);
            }
        }
        if ($risk && (! $check->risk_reviewer_id || $check->risk_reviewer_id === $check->reviewer_id || ! Gate::forUser(User::findOrFail($check->risk_reviewer_id))->allows('articles.verify') || ! Gate::forUser(User::findOrFail($check->risk_reviewer_id))->allows('publish', $article))) {
            throw ValidationException::withMessages(['verification' => 'Developing/high-impact news requires a distinct authorized human risk endorsement.']);
        }
    }

    public function carryForward(?int $previous, ArticleRevision $revision): void
    {
        if (! $previous) {
            return;
        }
        $old = EditorialCheck::where('article_revision_id', $previous)->first();
        if ($old && hash_equals($old->content_hash, $this->hash($revision->snapshot_json))) {
            $data = $old->only(['article_id', 'content_hash', 'report_json', 'assessments_json', 'advisory_json', 'reviewer_id', 'risk_reviewer_id', 'review_notes', 'risk_notes', 'status']);
            EditorialCheck::create($data + ['article_revision_id' => $revision->id]);
        }
    }
}
