<?php

namespace App\Services\Research;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ResearchClaim;
use App\Models\ResearchEvidence;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ContentFingerprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResearchService
{
    public function saveSource(?ResearchSource $record, array $data, User $actor): ResearchSource
    {
        Gate::forUser($actor)->authorize('ai.manage');
        $url = app(SourceUrl::class)->normalize($data['feed_url']);

        return DB::transaction(function () use ($record, $data, $actor, $url) {
            $source = $record ? ResearchSource::whereKey($record->id)->lockForUpdate()->firstOrFail() : new ResearchSource;
            if ($source->exists && $source->lock_version !== (int) $data['version']) {
                throw new DomainConflictException('Source changed. Reload before saving.');
            }
            if ($source->exists && $source->url_hash !== hash('sha256', $url)) {
                throw ValidationException::withMessages(['feed_url' => 'Create a new source to change its feed identity.']);
            }
            if (ResearchSource::where('url_hash', hash('sha256', $url))->when($source->exists, fn ($q) => $q->where('id', '!=', $source->id))->exists()) {
                throw ValidationException::withMessages(['feed_url' => 'This source feed is already registered.']);
            }
            $source->fill(array_intersect_key($data, array_flip(['name', 'source_type', 'ownership_group', 'rights_notes', 'is_active'])));
            $source->credibility_json = app(SourceCredibility::class)->assess($data, $actor);
            $source->fill(['feed_url' => $url, 'host' => parse_url($url, PHP_URL_HOST), 'url_hash' => hash('sha256', $url), 'approved_by' => $actor->id, 'approved_at' => now(), 'lock_version' => ($source->lock_version ?? 0) + 1])->save();
            $this->audit('research.source_saved', 'research_source', $source->id, $actor);

            return $source;
        });
    }

    public function reserve(array $input, User $actor): ResearchRequest
    {
        Gate::forUser($actor)->authorize('ai.manage');
        app(SourceTransport::class)->enabled();

        return DB::transaction(function () use ($input, $actor) {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            // Stable lock ordering serializes reservations across overlapping source sets.
            $sources = ResearchSource::whereIn('id', $input['source_ids'])->orderBy('id')->lockForUpdate()->get();
            $key = hash('sha256', $actor->id.'|'.$input['request_token']);
            if ($existing = ResearchRequest::where('request_key', $key)->first()) {
                $ids = array_map('intval', $input['source_ids']);
                sort($ids);
                if ($existing->topic !== $input['topic'] || $existing->locale !== $input['locale']
                    || ($existing->report_json['planned_for'] ?? null) !== ($input['planned_for'] ?? null)
                    || array_column($existing->source_snapshot, 'id') !== $ids) {
                    throw new DomainConflictException('Request token already belongs to other research.');
                }

                return $existing;
            }
            if ($sources->isEmpty() || $sources->count() !== count(array_unique($input['source_ids'])) || $sources->contains(fn ($s) => ! $s->is_active)) {
                throw new AiOperationException('SOURCE NOT APPROVED OR DISABLED');
            }
            if (ResearchRequest::where('actor_id', $actor->id)->whereIn('status', ['queued', 'processing'])->exists()) {
                throw new AiOperationException('RESEARCH ALREADY IN PROGRESS');
            }
            $snapshot = [];
            foreach ($sources as $source) {
                $count = (string) $source->quota_date === now()->utc()->toDateString() ? $source->reserved_requests : 0;
                if ($count >= config('research.daily_requests')) {
                    throw new AiOperationException('SOURCE DAILY REQUEST LIMIT');
                }
                $source->update(['quota_date' => now()->utc()->toDateString(), 'reserved_requests' => $count + 1]);
                $snapshot[] = $source->only(['id', 'name', 'host', 'feed_url', 'source_type', 'ownership_group', 'lock_version', 'rights_notes', 'credibility_json']);
            }
            $run = ResearchRequest::create(['actor_id' => $actor->id, 'request_key' => $key, 'topic' => $input['topic'], 'locale' => $input['locale'], 'source_snapshot' => $snapshot, 'report_json' => isset($input['planned_for']) ? ['planned_for' => $input['planned_for']] : null]);
            $this->audit('research.reserved', 'research_request', $run->id, $actor);

            return $run->refresh();
        });
    }

    public function execute(int $id): void
    {
        $run = DB::transaction(function () use ($id) {
            $r = ResearchRequest::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'queued') {
                return null;
            }
            $r->update(['status' => 'processing', 'started_at' => now()]);

            return $r;
        });
        if (! $run) {
            return;
        }
        try {
            $actor = User::findOrFail($run->actor_id);
            Gate::forUser($actor)->authorize('ai.manage');
            $rows = [];
            $reports = [];
            foreach ($run->source_snapshot as $snapshot) {
                $source = ResearchSource::findOrFail($snapshot['id']);
                $this->currentSource($source, $snapshot);
                $found = app(DiscoveryRegistry::class)->discover($source);
                $reports[] = array_diff_key($found, ['items' => true]);
                foreach ($found['items'] as $item) {
                    $origin = $item['origin'];
                    unset($item['origin']);
                    $rows[] = $item + ['research_request_id' => $run->id, 'research_source_id' => $source->id, 'retrieved_at' => now()->utc(), 'provenance_json' => $snapshot + ['response_hash' => $found['response_hash'], 'simulated' => $found['simulated'], 'declared_origin' => $origin]];
                }
            }
            DB::transaction(function () use ($run, $rows, $reports): void {
                $locked = ResearchRequest::whereKey($run->id)->lockForUpdate()->firstOrFail();
                foreach ($run->source_snapshot as $snapshot) {
                    $this->currentSource(ResearchSource::whereKey($snapshot['id'])->lockForUpdate()->firstOrFail(), $snapshot);
                }
                foreach ($rows as $row) {
                    if ($locked->evidence()->where('url_hash', $row['url_hash'])->exists()) {
                        continue;
                    }
                    $duplicates = ResearchEvidence::where(fn ($q) => $q->where('url_hash', $row['url_hash'])->orWhere('story_hash', $row['story_hash'])->orWhere('content_hash', $row['content_hash']))->limit(20)->pluck('id')->all();
                    $cms = app(DuplicateDetector::class)->articles($row['title']);
                    $row['provenance_json']['duplicate_evidence_ids'] = $duplicates;
                    $row['provenance_json']['duplicate_article_ids'] = $cms;
                    if ($cms) {
                        $row['flags_json'][] = 'existing_article_match';
                    }
                    $locked->evidence()->create($row);
                }
                $locked->update(['status' => 'completed', 'finished_at' => now(), 'report_json' => ['retrievals' => $reports, 'decision_basis' => 'No claim is verified by retrieval alone.'] + ($locked->report_json ?? []), 'lock_version' => $locked->lock_version + 1]);
            });
        } catch (\Throwable $e) {
            ResearchRequest::whereKey($id)->update(['status' => 'failed', 'error_category' => $e instanceof AiOperationException ? $e->category : 'RESEARCH PROCESSING FAILED', 'finished_at' => now()]);
        }
    }

    private function currentSource(ResearchSource $source, array $snapshot): void
    {
        if (! $source->is_active || $source->lock_version !== $snapshot['lock_version']) {
            throw new AiOperationException('SOURCE APPROVAL CHANGED');
        }
    }

    public function addClaim(ResearchRequest $record, array $data, User $actor): ResearchClaim
    {
        Gate::forUser($actor)->authorize('ai.manage');

        return DB::transaction(function () use ($record, $data, $actor) {
            $run = $this->lock($record, $data['version']);
            if ($run->status !== 'completed' || $run->claims()->count() >= 30) {
                throw new AiOperationException('CLAIM REVIEW UNAVAILABLE');
            }
            $event = empty($data['event_at']) ? null : app(FeedParser::class)->date($data['event_at']);
            if (! empty($data['event_at']) && ! $event) {
                throw ValidationException::withMessages(['event_at' => 'Supply a valid past event date with timezone.']);
            }
            $claim = $run->claims()->create(['claim_text' => $data['claim_text'], 'event_at' => $event, 'event_date_confirmed' => (bool) $data['event_date_confirmed'] && $event !== null, 'review_notes' => $data['review_notes'], 'reviewed_by' => $actor->id]);
            foreach ($data['links'] as $link) {
                $evidence = $run->evidence()->find($link['evidence_id']);
                if (! $evidence || ! str_contains($evidence->excerpt, $link['quote'])) {
                    throw ValidationException::withMessages(['links' => 'Every quote must occur verbatim in evidence from this request.']);
                }
                $claim->evidence()->attach($evidence->id, ['stance' => $link['stance'], 'quote' => $link['quote']]);
            }
            $this->decide($run);
            $this->audit('research.claim_recorded', 'research_request', $run->id, $actor);

            return $claim;
        });
    }

    public function decision(ResearchRequest $run): string
    {
        if ($run->status !== 'completed' || $run->claims()->where('is_active', true)->doesntExist()) {
            return 'insufficient_evidence';
        }
        foreach ($run->claims()->where('is_active', true)->with('evidence')->get() as $claim) {
            if ($claim->evidence->contains(fn ($e) => $e->pivot->stance === 'contradicts')) {
                return 'contradicted';
            }
        }
        $humanOutcome = app(ResearchReview::class)->humanOutcome($run);
        if ($humanOutcome !== null && $humanOutcome !== 'ready_for_editorial') {
            return $humanOutcome;
        }
        if (($run->editorial_context['multi_ai_required'] ?? false) && ! app(ResearchReview::class)->adjudicated($run)) {
            return 'insufficient_evidence';
        }
        foreach (['research_primary', 'research_secondary'] as $task) {
            $review = AiRun::where('research_request_id', $run->id)->where('task', $task)->latest('id')->first();
            if ($review && in_array($review->status, ['queued', 'processing'], true)) {
                return 'insufficient_evidence';
            }
            if ($review && $review->status === 'completed') {
                if (($review->result_json['research_fingerprint'] ?? '') !== $this->fingerprint($run)) {
                    return 'insufficient_evidence';
                }
                foreach ($review->result_json['reviews'] as $item) {
                    if ($item['verdict'] === 'contradicts' && ! app(ResearchReview::class)->adjudicated($run, $item['claim_id'])) {
                        return 'contradicted';
                    }
                    if ($item['verdict'] === 'insufficient' && ! app(ResearchReview::class)->adjudicated($run, $item['claim_id'])) {
                        return 'insufficient_evidence';
                    }
                }
            } elseif ($review) {
                return 'insufficient_evidence';
            }
        }
        foreach ($run->claims()->where('is_active', true)->with('evidence')->get() as $claim) {
            $owners = [];
            $hosts = [];
            $primary = false;
            $hashes = [];
            if (! $claim->event_at || ! $claim->event_date_confirmed) {
                return 'insufficient_evidence';
            }
            foreach ($claim->evidence as $evidence) {
                $snapshot = $evidence->provenance_json;
                $source = ResearchSource::find($evidence->research_source_id);
                if (! $source || ! $source->is_active || ! app(SourceCredibility::class)->eligible($source->credibility_json) || $source->lock_version !== $snapshot['lock_version'] || $evidence->flags_json || $evidence->pivot->stance !== 'supports' || ! $evidence->published_at || $evidence->published_at->lt(now()->utc()->subDays(30)) || $evidence->published_at->gt(now()->utc()->addMinutes(5))) {
                    continue;
                }
                if (isset($hashes[$evidence->content_hash])) {
                    continue;
                }
                $hashes[$evidence->content_hash] = true;
                $owners[strtolower($snapshot['ownership_group'])] = true;
                $hosts[$snapshot['host']] = true;
                $primary = $primary || in_array($snapshot['source_type'], ['primary', 'official'], true);
            }
            if (count($owners) < 2 || count($hosts) < 2 || count($hashes) < 2 || ! $primary) {
                return 'insufficient_evidence';
            }
        }

        return 'ready_for_editorial';
    }

    public function editorialContext(ResearchRequest $record, int $version, array $context, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('articles.verify');
        DB::transaction(function () use ($record, $version, $context, $actor): void {
            $run = $this->lock($record, $version);
            if ($run->status !== 'completed') {
                throw new AiOperationException('RESEARCH NOT COMPLETED');
            }
            $previous = $run->editorial_context ?? [];
            $run->update(['editorial_context' => array_intersect_key($context, array_flip(['risk_tags', 'event_date', 'development_notes'])) + array_intersect_key($previous, ['multi_ai_required' => true]), 'lock_version' => $run->lock_version + 1]);
            $this->audit('research.editorial_context', 'research_request', $run->id, $actor);
        });
    }

    public function additionalResearch(ResearchRequest $record, int $version, string $notes, User $actor): ResearchRequest
    {
        Gate::forUser($actor)->authorize('ai.manage');

        return DB::transaction(function () use ($record, $version, $notes, $actor) {
            $run = $this->lock($record, $version);
            $report = $run->report_json ?? [];
            if ($run->status !== 'completed' || isset($report['additional_request_id']) || isset($report['additional_parent_id'])) {
                throw new AiOperationException('ADDITIONAL RESEARCH LIMIT REACHED OR UNAVAILABLE');
            }
            foreach ($run->source_snapshot as $snapshot) {
                $this->currentSource(ResearchSource::findOrFail($snapshot['id']), $snapshot);
            }
            $child = $this->reserve(['topic' => $run->topic, 'locale' => $run->locale, 'source_ids' => array_column($run->source_snapshot, 'id'), 'request_token' => (string) Str::uuid()], $actor);
            $child->update(['report_json' => ['additional_parent_id' => $run->id, 'purpose' => $notes]]);
            $report['additional_request_id'] = $child->id;
            $report['additional_notes'] = $notes;
            $run->update(['report_json' => $report, 'lock_version' => $run->lock_version + 1]);
            $this->audit('research.additional_requested', 'research_request', $run->id, $actor);

            return $child;
        });
    }

    public function attachAdditional(ResearchRequest $record, int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        DB::transaction(function () use ($record, $version, $actor): void {
            $run = $this->lock($record, $version);
            $report = $run->report_json ?? [];
            $child = ResearchRequest::whereKey($report['additional_request_id'] ?? 0)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'completed' || $child->status !== 'completed' || ($child->report_json['additional_parent_id'] ?? null) !== $run->id || isset($report['additional_imported_at'])) {
                throw new AiOperationException('ADDITIONAL EVIDENCE NOT READY OR ALREADY IMPORTED');
            }
            foreach ($run->source_snapshot as $snapshot) {
                $this->currentSource(ResearchSource::findOrFail($snapshot['id']), $snapshot);
            }
            foreach ($child->evidence()->orderBy('id')->limit(40)->get() as $evidence) {
                if ($run->evidence()->where('url_hash', $evidence->url_hash)->where('content_hash', $evidence->content_hash)->exists()) {
                    continue;
                }
                if ($run->evidence()->where('url_hash', $evidence->url_hash)->exists()) {
                    continue;
                }
                $data = $evidence->only(['research_source_id', 'url', 'url_hash', 'story_hash', 'content_hash', 'title', 'excerpt', 'published_at', 'updated_source_at', 'retrieved_at', 'flags_json', 'provenance_json']);
                $data['provenance_json']['additional_evidence_id'] = $evidence->id;
                $data['provenance_json']['additional_request_id'] = $child->id;
                $run->evidence()->create($data);
            }
            $report['additional_imported_at'] = now()->utc()->toAtomString();
            $run->update(['report_json' => $report, 'lock_version' => $run->lock_version + 1]);
            $this->audit('research.additional_attached', 'research_request', $run->id, $actor);
        });
    }

    private function decide(ResearchRequest $run): void
    {
        $run->update(['decision' => $this->decision($run), 'lock_version' => $run->lock_version + 1]);
    }

    public function fingerprint(ResearchRequest $run): string
    {
        return ContentFingerprint::hash([$run->source_snapshot, $run->editorial_context, $run->evidence()->orderBy('id')->get()->toArray(), $run->claims()->with('evidence')->orderBy('id')->get()->toArray()]);
    }

    public function draftInput(ResearchRequest $record, array $data, User $actor): array
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('create', Article::class);
        if ($this->decision($record) !== 'ready_for_editorial') {
            throw new AiOperationException('RESEARCH EVIDENCE NOT READY');
        }
        $sources = $record->claims()->where('is_active', true)->with('evidence')->get()->flatMap->evidence->unique('id')->values();
        if ($sources->count() > 8) {
            throw new AiOperationException('DRAFT SOURCE LIMIT');
        }

        return ['request_token' => $data['request_token'], 'topic' => $record->topic, 'locale' => $record->locale, 'category_id' => (int) $data['category_id'], 'research_id' => $record->id, 'research_fingerprint' => $this->fingerprint($record), 'sources' => $sources->map(fn ($e, $i) => ['reference' => 'S'.($i + 1), 'url' => $e->url, 'publisher_name' => $e->provenance_json['name'], 'retrieved_at' => $e->retrieved_at->toDateTimeString(), 'evidence_excerpt' => $e->excerpt])->all()];
    }

    public function assertGeneration(array $input): void
    {
        foreach (['extraction_context', 'research_context'] as $key) {
            if (! isset($input[$key])) {
                continue;
            }
            $reviewed = ResearchRequest::findOrFail($input[$key]['research_id']);
            foreach ($reviewed->source_snapshot as $snapshot) {
                $this->currentSource(ResearchSource::findOrFail($snapshot['id']), $snapshot);
            }
        }
        if (isset($input['extraction_context'])) {
            $research = ResearchRequest::find($input['extraction_context']['research_id']);
            if (! $research || ! hash_equals($input['extraction_context']['research_fingerprint'], $this->fingerprint($research))) {
                throw new AiOperationException('RESEARCH EXTRACTION CONTEXT CHANGED');
            }
        }
        if (isset($input['research_context'])) {
            $r = ResearchRequest::find($input['research_context']['research_id']);
            if (! $r || $r->status !== 'completed' || ! hash_equals($input['research_context']['research_fingerprint'], $this->fingerprint($r))) {
                throw new AiOperationException('RESEARCH EVIDENCE CHANGED');
            }
        }
        if (! isset($input['research_id'])) {
            return;
        }
        $r = ResearchRequest::find($input['research_id']);
        if ($r && DB::transactionLevel() > 0) {
            $r = ResearchRequest::whereKey($r->id)->lockForUpdate()->firstOrFail();
            ResearchSource::whereIn('id', array_column($r->source_snapshot, 'id'))->orderBy('id')->lockForUpdate()->get();
        }
        if (! $r || $this->decision($r) !== 'ready_for_editorial' || ! hash_equals($input['research_fingerprint'] ?? '', $this->fingerprint($r))) {
            throw new AiOperationException('RESEARCH EVIDENCE CHANGED OR BLOCKED');
        }
    }

    public function validateReviewReservation(string $task, array $context, AiProvider $provider): void
    {
        $run = ResearchRequest::find($context['research_id'] ?? 0);
        if (! $run || $run->status !== 'completed' || $run->claims()->where('is_active', true)->doesntExist() || $context !== app(ResearchReview::class)->context($run)) {
            throw new AiOperationException('INVALID RESEARCH REVIEW CONTEXT');
        }
        if ($task === 'research_secondary') {
            $primary = AiRun::where('research_request_id', $run->id)->where('task', 'research_primary')->latest('id')->first();
            if (! $primary || $primary->status !== 'completed' || $primary->provider->provider_key === $provider->provider_key || ($primary->result_json['research_fingerprint'] ?? '') !== $context['research_fingerprint']) {
                throw new AiOperationException('SECONDARY REVIEW REQUIRES A DIFFERENT APPROVED PROVIDER');
            }
        }
    }

    public function publicationGuard(Article $article): void
    {
        foreach (AiRun::where('article_id', $article->id)->get() as $run) {
            $this->assertGeneration($run->request_payload ?? []);
        }
    }

    public function cancel(ResearchRequest $record, int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        DB::transaction(function () use ($record, $version, $actor): void {
            $run = $this->lock($record, $version);
            if ($run->status !== 'queued') {
                throw new DomainConflictException('Only queued research can be cancelled.');
            }
            $run->update(['status' => 'cancelled', 'finished_at' => now(), 'lock_version' => $run->lock_version + 1]);
            $this->audit('research.cancelled', 'research_request', $run->id, $actor);
        });
    }

    public function retireClaim(ResearchRequest $record, ResearchClaim $claim, int $version, string $notes, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        DB::transaction(function () use ($record, $claim, $version, $notes, $actor): void {
            $run = $this->lock($record, $version);
            if ($claim->research_request_id !== $run->id) {
                throw new AiOperationException('CLAIM NOT IN REQUEST');
            }
            $claim->update(['is_active' => false]);
            app(AuditLogService::class)->record('research.claim_retired', 'research_claim', $claim->id, ['reason' => $notes], $actor->id);
            $this->decide($run);
        });
    }

    private function lock(ResearchRequest $record, int $version): ResearchRequest
    {
        $run = ResearchRequest::whereKey($record->id)->lockForUpdate()->firstOrFail();
        if ($run->lock_version !== $version) {
            throw new DomainConflictException('Research changed. Reload before saving.');
        }

        return $run;
    }

    private function audit(string $action, string $type, int $id, User $actor): void
    {
        app(AuditLogService::class)->record($action, $type, $id, [], $actor->id);
    }
}
