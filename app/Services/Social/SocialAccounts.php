<?php

namespace App\Services\Social;

use App\Exceptions\DomainConflictException;
use App\Models\PublicationEvent;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

final class SocialAccounts
{
    public function __construct(private SocialRegistry $registry, private SocialTransport $http) {}

    public function link(string $provider, array $credential, string $destination, User $actor): SocialAccount
    {
        Gate::forUser($actor)->authorize('social.manage');
        $verified = $this->registry->adapter($provider)->verify($credential, $destination);
        Gate::forUser($actor->fresh())->authorize('social.manage');

        return DB::transaction(function () use ($provider, $verified, $actor): SocialAccount {
            $identity = ['platform' => $provider, 'remote_account_key' => $verified['remote_key']];
            SocialAccount::query()->firstOrCreate($identity, ['account_name' => $this->name($verified['name'])]);
            $account = SocialAccount::where($identity)->lockForUpdate()->firstOrFail();
            if ($account->refresh_started_at || $account->permission_state === 'revoking') {
                throw new DomainConflictException('Credential operation in progress.');
            }
            $account->update([
                'account_name' => $this->name($verified['name']), 'encrypted_credentials' => $verified['credentials'],
                'permissions_json' => $verified['permissions'], 'permission_state' => 'verified', 'is_active' => false,
                'verified_at' => now(), 'credential_expires_at' => $verified['expires_at'], 'authorized_by' => $actor->id,
                'authorization_version' => $account->authorization_version + 1, 'is_simulated' => $this->http->isolated(),
            ]);
            $this->audit('linked', $account, $actor);

            return $account;
        }, 3);
    }

    public function configure(int $id, array $data, User $actor): void
    {
        Gate::forUser($actor)->authorize('social.manage');
        if ($data['enabled']) {
            Gate::forUser($actor)->authorize('articles.publish');
        }
        DB::transaction(function () use ($id, $data, $actor): void {
            $account = SocialAccount::lockForUpdate()->findOrFail($id);
            if ($account->authorization_version !== (int) $data['version']) {
                throw new DomainConflictException('Destination changed. Reload it.');
            }
            if ($data['enabled'] && (! $this->ready($account) || ! $this->http->enabled($account->platform))) {
                throw new SocialFailure('destination_not_verified');
            }
            if (($data['image'] ?? false) && ! $this->registry->supportsImage($account->platform)) {
                throw new SocialFailure('destination_does_not_support_image_attachment');
            }
            if (($data['image'] ?? false) && $account->platform === 'x' && ! in_array('media.write', $account->permissions_json ?? [], true)) {
                throw new SocialFailure('provider_media_permission_missing');
            }
            $account->update([
                'is_active' => (bool) $data['enabled'],
                'distribution_json' => ['locale' => $data['locale'], 'image' => $this->registry->requiresImage($account->platform) || (bool) ($data['image'] ?? false)],
                'start_event_id' => (int) PublicationEvent::max('id'),
                'authorization_version' => $account->authorization_version + 1,
            ]);
            $this->audit('configured', $account, $actor);
        });
    }

    public function ready(SocialAccount $account, bool $permitExpiredRefreshable = false): bool
    {
        if ($account->permission_state !== 'verified' || $account->verified_at === null
            || $account->is_simulated !== $this->http->isolated() || ! $account->authorized_by
            || ! User::find($account->authorized_by)?->can('social.manage')) {
            return false;
        }
        try {
            $credentials = $account->encrypted_credentials;

            return is_array($credentials) && (($account->credential_expires_at?->isFuture() ?? true)
                || $permitExpiredRefreshable && $this->canRefresh($account->platform, $credentials));
        } catch (Throwable) {
            return false;
        }
    }

    private function canRefresh(string $provider, array $credentials): bool
    {
        return $this->registry->supportsRefresh($provider) && $this->registry->adapter($provider)->canRefresh($credentials);
    }

    public function refresh(int $id, int $version, ?User $actor = null): void
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('social.manage');
        }
        $account = DB::transaction(function () use ($id, $version): SocialAccount {
            $account = SocialAccount::lockForUpdate()->findOrFail($id);
            if (! $this->ready($account, true) || $account->authorization_version !== $version || $account->refresh_started_at
                || ! $this->canRefresh($account->platform, $account->encrypted_credentials)) {
                throw new SocialFailure('refresh_unavailable');
            }
            $this->http->requireEnabled($account->platform);
            $account->update(['refresh_started_at' => now()]);

            return $account;
        });
        try {
            $adapter = $this->registry->adapter($account->platform);
            $verified = $adapter->verify($adapter->refresh($account->encrypted_credentials), $account->remote_account_key);
        } catch (Throwable) {
            SocialAccount::whereKey($id)->where('authorization_version', $version)->update(['refresh_started_at' => null, 'is_active' => false, 'permission_state' => 'reconnect_required']);
            throw new SocialFailure('refresh_failed_reconnect_required');
        }
        DB::transaction(function () use ($id, $version, $verified, $actor): void {
            $account = SocialAccount::lockForUpdate()->findOrFail($id);
            if ($account->authorization_version !== $version || ! $account->refresh_started_at || ! $this->ready($account, true)) {
                throw new DomainConflictException('Authorization changed during refresh.');
            }
            $account->update(['encrypted_credentials' => $verified['credentials'], 'credential_expires_at' => $verified['expires_at'], 'permissions_json' => $verified['permissions'], 'verified_at' => now(), 'refresh_started_at' => null]);
            $this->audit('refreshed', $account, $actor);
        });
    }

    public function reverify(int $id, int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('social.manage');
        $account = SocialAccount::findOrFail($id);
        if ($account->authorization_version !== $version || ! $this->ready($account) || $account->refresh_started_at) {
            throw new SocialFailure('reverification_unavailable');
        }
        try {
            $grant = $this->registry->adapter($account->platform)->verify($account->encrypted_credentials, $account->remote_account_key);
        } catch (SocialFailure $error) {
            if (in_array($error->getMessage(), [
                'invalid_credential', 'permission_denied', 'credential_expired', 'facebook_page_permissions_missing',
                'facebook_page_scope_mismatch', 'facebook_page_mismatch', 'telegram_channel_mismatch',
                'telegram_post_permission_missing', 'invalid_x_grant', 'x_account_mismatch',
            ], true)) {
                $changed = SocialAccount::whereKey($id)->where('authorization_version', $version)->whereNull('refresh_started_at')
                    ->update(['is_active' => false, 'permission_state' => 'reconnect_required', 'authorization_version' => $version + 1]);
                if ($changed) {
                    $this->audit('verification_failed', $account, $actor);
                }
            }
            throw $error;
        }
        DB::transaction(function () use ($id, $version, $actor, $grant): void {
            $account = SocialAccount::lockForUpdate()->findOrFail($id);
            if ($account->authorization_version !== $version || $account->refresh_started_at || ! $this->ready($account)) {
                throw new DomainConflictException('Authorization changed during verification.');
            }
            $account->update(['verified_at' => now(), 'credential_expires_at' => $grant['expires_at'], 'permissions_json' => $grant['permissions'], 'encrypted_credentials' => $grant['credentials']]);
            $this->audit('verified', $account, $actor);
        });
    }

    public function disconnect(int $id, int $version, bool $revoke, User $actor): void
    {
        Gate::forUser($actor)->authorize('social.manage');
        $account = DB::transaction(function () use ($id, $version, $revoke, $actor): SocialAccount {
            $account = SocialAccount::lockForUpdate()->findOrFail($id);
            if ($account->authorization_version !== $version || $account->permission_state === 'revoking') {
                throw new DomainConflictException('Destination changed. Reload it.');
            }
            if ($revoke && ($account->platform !== 'x' || $account->is_simulated !== $this->http->isolated() || $account->refresh_started_at || ! $account->encrypted_credentials)) {
                throw new SocialFailure('remote_revocation_unavailable');
            }
            $values = ['is_active' => false, 'refresh_started_at' => null, 'authorization_version' => $version + 1, 'permission_state' => $revoke ? 'revoking' : 'disconnected'];
            if (! $revoke) {
                $values['encrypted_credentials'] = null;
            }
            $account->update($values);
            $this->audit($revoke ? 'revocation_requested' : 'disconnected', $account, $actor);

            return $account;
        });
        if (! $revoke) {
            return;
        }
        $status = 'revoked';
        try {
            app(XPosts::class)->revoke($account->encrypted_credentials);
        } catch (Throwable) {
            $status = 'revocation_unconfirmed';
        }
        $account->update(['encrypted_credentials' => null, 'permission_state' => $status]);
        $this->audit($status, $account, $actor);
    }

    private function name(string $name): string
    {
        return mb_substr(trim(strip_tags($name)), 0, 120) ?: 'Verified destination';
    }

    private function audit(string $action, SocialAccount $account, ?User $actor): void
    {
        app(AuditLogService::class)->record('social.account_'.$action, 'social_account', $account->id, ['platform' => $account->platform], $actor?->id, $actor ? 'user' : 'worker');
    }
}
