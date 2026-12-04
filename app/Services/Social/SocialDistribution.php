<?php

namespace App\Services\Social;

use App\Enums\SocialAttemptResult;
use App\Enums\SocialDeliveryStatus as Status;
use App\Jobs\DeliverSocialPost;
use App\Models\PublicationEvent;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ContentFingerprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

final class SocialDistribution
{
    public const MAX_ATTEMPTS = 3;

    private const MAX_PREPARATION_STEPS = 6;

    public function __construct(
        private SocialConfiguration $configuration,
        private SocialAccounts $accounts,
        private SocialTransport $http,
        private SocialPayload $payloads,
        private SocialRegistry $registry,
    ) {}

    public function fanOut(int $id): int
    {
        $created = DB::transaction(function () use ($id): array {
            $settings = $this->configuration->current(true);
            $event = PublicationEvent::lockForUpdate()->find($id);
            if (! $event || $event->state !== 'pending' || ! $this->configuration->active($settings) || $event->id <= $settings['start_event_id']) {
                return [];
            }
            $platforms = $this->enabledPlatforms($settings);
            if (! $platforms) {
                return [];
            }
            $article = $this->payloads->article($event);
            if (! $article) {
                $event->update(['state' => 'social_skipped', 'dispatched_at' => now()]);

                return [];
            }
            $created = [];
            $accounts = SocialAccount::where('is_active', true)->where('is_simulated', $this->http->isolated())
                ->where('start_event_id', '<', $event->id)->whereIn('platform', $platforms)->orderBy('id')->cursor();
            foreach ($accounts as $account) {
                if (! $this->accounts->ready($account, true)) {
                    continue;
                }
                $payload = null;
                $reason = null;
                try {
                    $payload = $this->payloads->make($article, $account, $settings);
                } catch (SocialFailure $error) {
                    $reason = $error->getMessage();
                }
                $delivery = SocialDelivery::firstOrCreate(
                    ['publication_event_id' => $event->id, 'social_account_id' => $account->id],
                    [
                        'status' => $reason ? Status::Skipped : Status::Queued, 'payload_hash' => ContentFingerprint::hash($payload ?? []),
                        'payload_json' => $payload, 'last_error_redacted' => $reason, 'is_simulated' => $this->http->isolated(),
                        'next_retry_at' => $reason ? null : $event->created_at->copy()->addMinutes($settings['delay_minutes']),
                    ]
                );
                if ($delivery->wasRecentlyCreated && $delivery->status === Status::Queued) {
                    $created[] = $delivery->id;
                }
            }
            $event->update(['state' => 'social_fanned_out', 'dispatched_at' => now()]);

            return $created;
        }, 3);
        foreach ($created as $delivery) {
            $this->enqueue($delivery);
        }

        return count($created);
    }

    public function enqueue(int $id): void
    {
        try {
            DeliverSocialPost::dispatch($id);
        } catch (Throwable) {
            // The persisted queued row is the recovery source.
            app(AuditLogService::class)->record('social.queue_dispatch_deferred', 'social_delivery', $id, actorType: 'worker');
        }
    }

    public function tick(): array
    {
        DB::table('social_oauth_attempts')->where('expires_at', '<=', now())->orderBy('expires_at')->limit(100)->delete();
        SocialAccount::where('refresh_started_at', '<=', now()->subMinutes(3))->update(['is_active' => false, 'refresh_started_at' => null, 'permission_state' => 'reconnect_required']);
        SocialAccount::where('permission_state', 'revoking')->where('updated_at', '<=', now()->subMinutes(3))->update(['encrypted_credentials' => null, 'permission_state' => 'revocation_unconfirmed']);
        $stale = SocialDelivery::where('status', Status::Sending)->where('attempt_started_at', '<=', now()->subMinutes(3))->orderBy('id')->limit(50)->pluck('id');
        foreach ($stale as $id) {
            $this->markUnknown($id, 'worker_outcome_unknown');
        }

        $settings = $this->configuration->current();
        $platforms = $this->enabledPlatforms($settings);
        if (! $this->configuration->active($settings) || ! $platforms) {
            return ['events' => 0, 'queued' => 0, 'recovered' => $stale->count()];
        }
        $events = PublicationEvent::where('state', 'pending')->where('id', '>', $settings['start_event_id'])->orderBy('id')->limit(50)->pluck('id');
        foreach ($events as $id) {
            $this->fanOut($id);
        }
        $due = $this->inWindow($settings)
            ? SocialDelivery::whereIn('status', [Status::Queued, Status::RetryWait])->where('is_simulated', $this->http->isolated())
                ->whereHas('socialAccount', fn ($query) => $query->whereIn('platform', $platforms))
                ->where('next_retry_at', '<=', now())->orderBy('next_retry_at')->orderBy('id')->limit(100)->pluck('id')
            : collect();
        foreach ($due as $id) {
            $this->enqueue($id);
        }

        return ['events' => $events->count(), 'queued' => $due->count(), 'recovered' => $stale->count()];
    }

    public function deliver(int $id): void
    {
        $candidate = SocialDelivery::with('socialAccount')->find($id);
        if (! $candidate) {
            return;
        }
        $account = $candidate->socialAccount;
        if ($this->due($candidate) && $this->registry->supportsRefresh($account->platform) && $account->credential_expires_at?->lte(now()->addSeconds(30))
            && $this->eligible($candidate, $account, $this->configuration->current(), true)) {
            try {
                $this->accounts->refresh($account->id, $account->authorization_version);
            } catch (SocialFailure) {
                if ($account->fresh()->refresh_started_at) {
                    return;
                }
            }
        }

        $attempt = DB::transaction(function () use ($id): ?int {
            $settings = $this->configuration->current(true);
            $delivery = SocialDelivery::lockForUpdate()->findOrFail($id);
            if (! $this->due($delivery) || ! $this->inWindow($settings)) {
                return null;
            }
            $account = SocialAccount::lockForUpdate()->findOrFail($delivery->social_account_id);
            if (! $this->eligible($delivery, $account, $settings)) {
                $delivery->update(['status' => Status::Skipped, 'last_error_redacted' => 'delivery_gate_closed_or_revision_changed', 'next_retry_at' => null]);

                return null;
            }
            if ($account->refresh_started_at || ! $this->capacity($account->id, $settings)) {
                $delivery->update(['next_retry_at' => now()->addMinute()]);

                return null;
            }
            $preparationSteps = $delivery->provider_media_json['steps'] ?? 0;
            if ($delivery->attempt_count - $preparationSteps >= self::MAX_ATTEMPTS) {
                $delivery->update(['status' => Status::Failed, 'next_retry_at' => null, 'last_error_redacted' => 'attempt_limit_reached']);

                return null;
            }
            $attempt = $delivery->attempt_count + 1;
            $delivery->update(['status' => Status::Sending, 'attempt_count' => $attempt, 'attempt_started_at' => now(), 'next_retry_at' => null]);

            return $attempt;
        }, 3);
        if ($attempt === null) {
            return;
        }
        $delivery = SocialDelivery::with('socialAccount')->findOrFail($id);
        $account = $delivery->socialAccount;
        $settings = $this->configuration->current();
        if ($delivery->status !== Status::Sending || $delivery->attempt_count !== $attempt) {
            return;
        }
        if (! $this->eligible($delivery, $account, $settings) || ! $this->inWindow($settings) || $account->refresh_started_at) {
            $this->finish($id, $attempt, Status::Skipped, SocialAttemptResult::PermanentError, 'delivery_gate_closed');

            return;
        }
        try {
            $adapter = $this->registry->adapter($account->platform);
            $payload = $delivery->payload_json;
            if ($adapter instanceof StagedSocialProvider && $adapter->needsPreparation($payload)) {
                if (($delivery->provider_media_json['expires_at'] ?? PHP_INT_MAX) <= now()->timestamp) {
                    throw new SocialFailure('provider_media_expired');
                }
                if (! ($delivery->provider_media_json['ready'] ?? false)) {
                    $this->prepare($adapter, $account, $delivery);

                    return;
                }
                $payload['provider_media_id'] = $delivery->provider_media_json['id'];
            }
            $receipt = $adapter->publish($account, $payload);
        } catch (SocialFailure $error) {
            $this->failure($delivery, $error);

            return;
        } catch (Throwable) {
            $this->finish($id, $attempt, Status::Unknown, SocialAttemptResult::UnknownOutcome, 'provider_outcome_unknown');

            return;
        }
        $this->finish($id, $attempt, Status::Delivered, SocialAttemptResult::Success, null, $receipt['status'], [
            'remote_post_id' => $receipt['id'], 'remote_post_url' => $receipt['url'], 'delivered_at' => now(),
        ]);
    }

    private function prepare(StagedSocialProvider $adapter, SocialAccount $account, SocialDelivery $delivery): void
    {
        $previous = $delivery->provider_media_json ?? [];
        $steps = ($previous['steps'] ?? 0) + 1;
        if ($steps > self::MAX_PREPARATION_STEPS) {
            throw new SocialFailure('media_processing_limit_reached');
        }
        try {
            $media = $adapter->prepare($account, $delivery->payload_json, $previous['id'] ?? null);
        } catch (SocialFailure $error) {
            if (isset($previous['id']) && ! $error->uncertain && in_array($error->getMessage(), ['provider_unavailable', 'transport_outcome_unknown'], true)) {
                throw new SocialFailure('media_status_retry', $error->httpStatus, 60);
            }
            throw $error;
        }
        $this->finish($delivery->id, $delivery->attempt_count, Status::Queued, SocialAttemptResult::MediaPreparation,
            $media['ready'] ? 'media_ready' : 'media_processing', extras: [
                'provider_media_json' => ['id' => $media['id'], 'ready' => $media['ready'], 'steps' => $steps]
                    + (isset($previous['expires_at']) ? ['expires_at' => $previous['expires_at']] : array_intersect_key($media, ['expires_at' => true])),
                'next_retry_at' => now()->addSeconds(max(60, $media['check_after_secs'] ?? 0)),
            ]);
    }

    private function failure(SocialDelivery $delivery, SocialFailure $error): void
    {
        $extras = [];
        $status = Status::Failed;
        $result = SocialAttemptResult::PermanentError;
        if ($error->uncertain) {
            $status = Status::Unknown;
            $result = SocialAttemptResult::UnknownOutcome;
        } elseif ($error->retryAfter !== null) {
            $result = SocialAttemptResult::RateLimited;
            if ($delivery->attempt_count - ($delivery->provider_media_json['steps'] ?? 0) < self::MAX_ATTEMPTS) {
                $status = Status::RetryWait;
                $extras['next_retry_at'] = now()->addSeconds(max(30, $error->retryAfter));
            }
        }
        if (in_array($error->getMessage(), ['invalid_credential', 'permission_denied'], true)) {
            SocialAccount::whereKey($delivery->social_account_id)->where('authorization_version', $delivery->payload_json['authorization_version'])
                ->update(['is_active' => false, 'permission_state' => 'reconnect_required']);
        }
        $this->finish($delivery->id, $delivery->attempt_count, $status, $result, $error->getMessage(), $error->httpStatus, $extras);
    }

    private function finish(int $id, int $attempt, Status $status, SocialAttemptResult $result, ?string $category, ?int $http = null, array $extras = []): void
    {
        DB::transaction(function () use ($id, $attempt, $status, $result, $category, $http, $extras): void {
            $delivery = SocialDelivery::lockForUpdate()->findOrFail($id);
            if ($delivery->status !== Status::Sending || $delivery->attempt_count !== $attempt) {
                return;
            }
            DB::table('social_attempts')->insert([
                'social_delivery_id' => $id, 'attempt_no' => $attempt, 'result_category' => $result->value,
                'http_status' => $http, 'redacted_response' => $category, 'created_at' => $delivery->attempt_started_at ?? now(),
            ]);
            $delivery->update($extras + ['status' => $status, 'last_error_redacted' => $category, 'next_retry_at' => null]);
        });
    }

    public function markUnknown(int $id, string $reason): void
    {
        $delivery = SocialDelivery::find($id);
        if ($delivery?->status === Status::Sending) {
            $this->finish($id, $delivery->attempt_count, Status::Unknown, SocialAttemptResult::UnknownOutcome, $reason);
        }
    }

    public function operate(int $id, string $action, User $actor, ?string $reference = null, ?string $note = null): void
    {
        Gate::forUser($actor)->authorize('social.manage');
        $delivery = SocialDelivery::with('socialAccount')->findOrFail($id);
        if ($action === 'retry') {
            Gate::forUser($actor)->authorize('articles.publish');
            if ($delivery->status !== Status::RetryWait || ! $this->due($delivery)) {
                throw new SocialFailure('only_due_rate_limited_attempts_can_retry');
            }
            $this->enqueue($id);
        } elseif ($action === 'cancel') {
            DB::transaction(function () use ($id): void {
                $locked = SocialDelivery::lockForUpdate()->findOrFail($id);
                if (! in_array($locked->status, [Status::Pending, Status::Queued, Status::RetryWait], true)) {
                    throw new SocialFailure('cannot_cancel_in_flight_or_completed_delivery');
                }
                $locked->update(['status' => Status::Skipped, 'last_error_redacted' => 'operator_cancelled', 'next_retry_at' => null]);
            });
        } elseif ($action === 'reconcile') {
            if ($delivery->status !== Status::Unknown) {
                throw new SocialFailure('only_unknown_deliveries_can_be_reconciled');
            }
            if ($reference !== null) {
                $account = $delivery->socialAccount;
                if ($account->platform !== 'x' || isset($delivery->payload_json['image_url']) || ! $this->accounts->ready($account) || $delivery->is_simulated !== $this->http->isolated()
                    || $account->authorization_version !== ($delivery->payload_json['authorization_version'] ?? null)) {
                    throw new SocialFailure('remote_lookup_not_available');
                }
                $url = app(XPosts::class)->lookup($account, $delivery->payload_json, $reference, $delivery->attempt_started_at);
                SocialDelivery::whereKey($id)->where('status', Status::Unknown)->update([
                    'status' => Status::Delivered, 'remote_post_id' => $reference, 'remote_post_url' => $url, 'delivered_at' => now(), 'last_error_redacted' => null,
                ]);
            }
        } else {
            throw new SocialFailure('unsupported_delivery_action');
        }
        app(AuditLogService::class)->record('social.delivery_'.$action, 'social_delivery', $id, ['note' => $note, 'verified_remote_id' => $reference], $actor->id);
    }

    private function eligible(SocialDelivery $delivery, SocialAccount $account, array $settings, bool $refreshable = false): bool
    {
        if (! $this->configuration->active($settings) || ! $account->is_active || ! in_array($account->platform, $this->enabledPlatforms($settings), true)
            || $delivery->publication_event_id <= max($settings['start_event_id'], $account->start_event_id)
            || $delivery->is_simulated !== $this->http->isolated() || ! $this->accounts->ready($account, $refreshable) || ! $delivery->payload_json) {
            return false;
        }
        $article = $this->payloads->article($delivery->publicationEvent);
        if (! $article) {
            return false;
        }
        try {
            return hash_equals($delivery->payload_hash, ContentFingerprint::hash($this->payloads->make($article, $account, $settings)));
        } catch (SocialFailure) {
            return false;
        }
    }

    private function enabledPlatforms(array $settings): array
    {
        return array_values(array_filter($settings['platforms'], $this->http->enabled(...)));
    }

    private function inWindow(array $settings): bool
    {
        if (! $settings['window_start'] || ! $settings['window_end']) {
            return true;
        }
        $local = now($settings['timezone'])->format('H:i');
        $start = $settings['window_start'];
        $end = $settings['window_end'];

        return $start < $end ? $local >= $start && $local < $end : $local >= $start || $local < $end;
    }

    private function due(SocialDelivery $delivery): bool
    {
        return in_array($delivery->status, [Status::Queued, Status::RetryWait], true)
            && $delivery->next_retry_at !== null && $delivery->next_retry_at->lte(now());
    }

    private function capacity(int $account, array $settings): bool
    {
        $sending = SocialDelivery::where('status', Status::Sending)->where('is_simulated', $this->http->isolated());
        if ((clone $sending)->count() >= $settings['max_concurrent'] || (clone $sending)->where('social_account_id', $account)->exists()) {
            return false;
        }
        $today = now('UTC')->startOfDay();
        $attempts = DB::table('social_attempts as attempt')->join('social_deliveries as delivery', 'delivery.id', '=', 'attempt.social_delivery_id')
            ->where('delivery.is_simulated', $this->http->isolated())->where('attempt.created_at', '>=', $today);
        $todaySending = $sending->where('attempt_started_at', '>=', $today);

        return (clone $attempts)->count() + (clone $todaySending)->count() < $settings['daily_limit']
            && (clone $attempts)->where('delivery.social_account_id', $account)->count() < $settings['account_daily_limit'];
    }
}
