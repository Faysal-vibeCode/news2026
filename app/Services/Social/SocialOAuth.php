<?php

namespace App\Services\Social;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SocialOAuth
{
    private const TABLE = 'social_oauth_attempts';

    public function __construct(private SocialTransport $http, private SocialRegistry $registry, private SocialAccounts $accounts) {}

    public function begin(string $provider, Request $request): string
    {
        Gate::authorize('social.manage');
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $redirect = $this->redirect($provider);
        $url = $this->registry->oauth($provider)->authorizationUrl($state, $redirect, $verifier);
        DB::table(self::TABLE)->insert([
            'state_hash' => hash('sha256', $state), 'actor_id' => $request->user()->id, 'platform' => $provider,
            'session_hash' => $this->session($request), 'redirect_hash' => hash('sha256', $redirect),
            'encrypted_verifier' => Crypt::encryptString($verifier), 'expires_at' => now()->addMinutes(10),
        ]);

        return $url;
    }

    public function callback(string $provider, Request $request): void
    {
        Gate::authorize('social.manage');
        $state = $request->query('state');
        if (! is_string($state) || ! preg_match('/^[a-f0-9]{64}$/D', $state)) {
            throw new SocialFailure('invalid_authorization_state');
        }
        $hash = hash('sha256', $state);
        $redirect = $this->redirect($provider);
        $row = DB::transaction(function () use ($hash, $provider, $request, $redirect): object {
            $row = $this->attempt($hash, $request, true);
            if ($row->platform !== $provider || $row->consumed_at || ! hash_equals($row->redirect_hash, hash('sha256', $redirect))) {
                throw new SocialFailure('invalid_authorization_state');
            }
            DB::table(self::TABLE)->where('state_hash', $hash)->update(['consumed_at' => now(), 'encrypted_verifier' => null]);

            return $row;
        });
        $code = $request->query('code');
        if ($request->query('error') !== null || ! is_string($code) || $code === '' || strlen($code) > 4096 || preg_match('/[\x00-\x20\x7f]/', $code)) {
            throw new SocialFailure('authorization_denied_or_invalid');
        }
        $destinations = $this->registry->oauth($provider)->exchange($code, $redirect, Crypt::decryptString($row->encrypted_verifier));
        if (! $destinations) {
            throw new SocialFailure('no_authorized_destinations');
        }
        $actor = User::findOrFail($row->actor_id);
        Gate::forUser($actor)->authorize('social.manage');
        $this->attempt($hash, $request);
        DB::table(self::TABLE)->where('state_hash', $hash)->update(['encrypted_destinations' => Crypt::encrypt($destinations)]);
        $request->session()->put('social.destination_attempt', $hash);
    }

    public function choices(Request $request): array
    {
        $hash = $request->session()->get('social.destination_attempt');
        if (! is_string($hash)) {
            return [];
        }
        try {
            $row = $this->attempt($hash, $request);
            if (! $row->encrypted_destinations || $row->confirmed_at) {
                return [];
            }

            return array_map(fn ($entry) => mb_substr(strip_tags($entry['name']), 0, 120), Crypt::decrypt($row->encrypted_destinations));
        } catch (SocialFailure) {
            return [];
        }
    }

    public function confirm(string $destination, Request $request): void
    {
        Gate::authorize('social.manage');
        $hash = $request->session()->get('social.destination_attempt');
        if (! is_string($hash)) {
            throw new SocialFailure('no_authorized_destinations');
        }
        [$provider, $credential] = DB::transaction(function () use ($hash, $destination, $request): array {
            $row = $this->attempt($hash, $request, true);
            $choices = $row->encrypted_destinations ? Crypt::decrypt($row->encrypted_destinations) : [];
            if (! $row->consumed_at || $row->confirmed_at || ! isset($choices[$destination])) {
                throw new SocialFailure('destination_not_authorized');
            }
            DB::table(self::TABLE)->where('state_hash', $hash)->update(['confirmed_at' => now(), 'encrypted_destinations' => null]);

            return [$row->platform, $choices[$destination]['credentials']];
        });
        $request->session()->forget('social.destination_attempt');
        $this->accounts->link($provider, $credential, $destination, $request->user());
    }

    private function attempt(string $hash, Request $request, bool $lock = false): object
    {
        $row = DB::table(self::TABLE)->where('state_hash', $hash)->when($lock, fn ($query) => $query->lockForUpdate())->first();
        if (! $row || (int) $row->actor_id !== $request->user()->id || ! hash_equals($row->session_hash, $this->session($request))
            || Carbon::parse($row->expires_at)->lte(now())) {
            throw new SocialFailure('invalid_or_expired_authorization');
        }

        return $row;
    }

    private function session(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    private function redirect(string $provider): string
    {
        $this->registry->oauth($provider);

        return $this->http->origin().route('admin.social.callback', ['provider' => $provider], false);
    }
}
