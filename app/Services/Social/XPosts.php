<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Services\MediaObjectStorage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

final class XPosts implements OAuthProvider, RefreshableSocialProvider, StagedSocialProvider
{
    private const SCOPES = ['tweet.read', 'tweet.write', 'users.read', 'offline.access'];

    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'x';
    }

    private function configuration(): array
    {
        $config = config('social.x');
        if (! $config['client_id'] || ! $config['client_secret']) {
            throw new SocialFailure('x_app_not_configured');
        }

        return $config;
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        $this->http->requireEnabled($this->key());

        return 'https://x.com/i/oauth2/authorize?'.http_build_query([
            'client_id' => $this->configuration()['client_id'], 'redirect_uri' => $redirect, 'state' => $state,
            'scope' => implode(' ', config('social.x.media_enabled') ? [...self::SCOPES, 'media.write'] : self::SCOPES),
            'response_type' => 'code', 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        $credential = $this->token(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirect, 'code_verifier' => $verifier]);
        $verified = $this->verify($credential, '');

        return [$verified['remote_key'] => ['name' => $verified['name'], 'credentials' => $credential]];
    }

    public function refresh(array $credential): array
    {
        return $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $credential['refresh_token'] ?? throw new SocialFailure('refresh_unavailable')]);
    }

    public function canRefresh(array $credentials): bool
    {
        return $this->validToken($credentials['refresh_token'] ?? null);
    }

    public function revoke(array $credential): void
    {
        $config = $this->configuration();
        $basic = [$config['client_id'], $config['client_secret']];
        foreach (['refresh_token', 'access_token'] as $type) {
            if (! empty($credential[$type])) {
                $this->http->request($this->key(), 'POST', '/2/oauth2/revoke', ['token' => $credential[$type], 'token_type_hint' => $type], form: true, basic: $basic);
            }
        }
    }

    private function token(array $data): array
    {
        $config = $this->configuration();
        $result = $this->http->request($this->key(), 'POST', '/2/oauth2/token', $data, form: true, basic: [$config['client_id'], $config['client_secret']])['body'];
        $scopes = preg_split('/\s+/', (string) ($result['scope'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        if (! $this->validToken($result['access_token'] ?? null) || ! $this->validToken($result['refresh_token'] ?? null)
            || strtolower((string) ($result['token_type'] ?? '')) !== 'bearer' || array_diff(self::SCOPES, $scopes)
            || ! is_int($result['expires_in'] ?? null) || $result['expires_in'] < 30 || $result['expires_in'] > 86400) {
            throw new SocialFailure('invalid_x_grant');
        }

        return ['access_token' => $result['access_token'], 'refresh_token' => $result['refresh_token'], 'scopes' => $scopes, 'expires_at' => now()->addSeconds($result['expires_in'])->timestamp];
    }

    private function validToken(mixed $token): bool
    {
        return is_string($token) && strlen($token) <= 4096 && preg_match('/^[\x21-\x7e]+$/D', $token);
    }

    public function verify(array $credentials, string $destination): array
    {
        if (! $this->validToken($credentials['access_token'] ?? null) || array_diff(self::SCOPES, $credentials['scopes'] ?? [])
            || ($credentials['expires_at'] ?? 0) <= now()->timestamp) {
            throw new SocialFailure('invalid_x_grant');
        }
        $user = $this->http->request($this->key(), 'GET', '/2/users/me', [], $credentials['access_token'])['body']['data'] ?? [];
        $id = (string) ($user['id'] ?? '');
        if (! preg_match('/^[0-9]{1,22}$/D', $id) || ($destination !== '' && $id !== $destination)) {
            throw new SocialFailure('x_account_mismatch');
        }

        return [
            'remote_key' => $id, 'name' => (string) ($user['name'] ?? $id), 'credentials' => $credentials,
            'permissions' => $credentials['scopes'], 'expires_at' => Carbon::createFromTimestampUTC($credentials['expires_at']),
        ];
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        $params = ['text' => $this->format($payload)];
        if ($this->needsPreparation($payload)) {
            $this->requireMediaScope($account);
            $mediaId = $payload['provider_media_id'] ?? '';
            if (! is_string($mediaId) || ! preg_match('/^[0-9]{1,19}$/D', $mediaId)) {
                throw new SocialFailure('unverified_provider_media');
            }
            $caption = SocialCaption::withLink($payload);
            $lengthWithoutUrl = mb_strlen(str_replace($payload['url'], '', $caption));
            if (2 * $lengthWithoutUrl + 23 > 280) {
                $caption = SocialCaption::withLink(array_replace($payload, ['text' => '']));
            }
            if (2 * mb_strlen(str_replace($payload['url'], '', $caption)) + 23 > 280) {
                throw new SocialFailure('provider_payload_too_long');
            }
            $params = ['text' => $caption, 'media' => ['media_ids' => [$mediaId]]];
        }
        $result = $this->http->request($this->key(), 'POST', '/2/tweets', $params, $account->encrypted_credentials['access_token'], publishing: true);
        $id = (string) ($result['body']['data']['id'] ?? '');
        if (! preg_match('/^[0-9]{1,22}$/D', $id)) {
            throw new SocialFailure('invalid_publication_receipt', $result['status'], uncertain: true);
        }

        return ['id' => $id, 'url' => 'https://x.com/i/status/'.$id, 'status' => $result['status']];
    }

    public function needsPreparation(array $payload): bool
    {
        return isset($payload['image_url']);
    }

    public function prepare(SocialAccount $account, array $payload, ?string $existingId): array
    {
        $this->requireMediaScope($account);
        $bearer = $account->encrypted_credentials['access_token'];
        if ($existingId !== null) {
            if (! preg_match('/^[0-9]{1,19}$/D', $existingId)) {
                throw new SocialFailure('unverified_provider_media');
            }
            $response = $this->http->request($this->key(), 'GET', '/2/media/upload', ['media_id' => $existingId], $bearer)['body']['data'] ?? [];
        } else {
            $this->http->requireEnabled($this->key());
            $bytes = $this->imageBytes($payload['image_asset'] ?? []);
            $response = $this->http->request($this->key(), 'POST', '/2/media/upload', [
                'media' => base64_encode($bytes), 'media_category' => 'tweet_image',
            ], $bearer, publishing: true)['body']['data'] ?? [];
        }
        $id = $response['id'] ?? '';
        $ttl = $response['expires_after_secs'] ?? null;
        if (! is_string($id) || ! preg_match('/^[0-9]{1,19}$/D', $id) || ($existingId !== null && $id !== $existingId)
            || ($existingId === null && (! is_int($ttl) || $ttl < 60 || $ttl > 86400))) {
            throw new SocialFailure('unverified_provider_media', uncertain: $existingId === null);
        }
        $state = $response['processing_info']['state'] ?? ($existingId === null ? 'succeeded' : null);
        if (! in_array($state, ['succeeded', 'pending', 'in_progress'], true)) {
            throw new SocialFailure('provider_media_unavailable');
        }
        $delay = $response['processing_info']['check_after_secs'] ?? 60;

        return ['id' => $id, 'ready' => $state === 'succeeded', 'check_after_secs' => is_int($delay) && $delay > 0 ? min($delay, 3600) : 60]
            + ($existingId === null ? ['expires_at' => now()->timestamp + $ttl] : []);
    }

    private function requireMediaScope(SocialAccount $account): void
    {
        if (! config('social.x.media_enabled') || ! in_array('media.write', $account->permissions_json ?? [], true)) {
            throw new SocialFailure('provider_media_permission_missing');
        }
    }

    private function imageBytes(array $asset): string
    {
        $disk = config('media.public_disk');
        $key = $asset['key'] ?? '';
        if (($this->http->isolated() && config('filesystems.disks.'.$disk.'.driver') !== 'local')
            || ! is_string($key) || ! app(MediaObjectStorage::class)->safeKey($key) || ! str_starts_with($key, 'media/')
            || ! is_string($asset['checksum'] ?? null) || ! is_int($asset['bytes'] ?? null) || $asset['bytes'] < 1 || $asset['bytes'] > 5000000) {
            throw new SocialFailure('approved_public_image_unavailable');
        }
        $stream = Storage::disk($disk)->readStream($key);
        if (! is_resource($stream)) {
            throw new SocialFailure('approved_public_image_unavailable');
        }
        try {
            $bytes = stream_get_contents($stream, $asset['bytes'] + 1);
        } finally {
            fclose($stream);
        }
        if (! is_string($bytes) || strlen($bytes) !== $asset['bytes'] || ! hash_equals($asset['checksum'], hash('sha256', $bytes))
            || ! in_array($asset['mime'] ?? '', ['image/jpeg', 'image/png'], true) || (@getimagesizefromstring($bytes)['mime'] ?? '') !== $asset['mime']) {
            throw new SocialFailure('approved_public_image_unavailable');
        }

        return $bytes;
    }

    public function lookup(SocialAccount $account, array $payload, string $id, \DateTimeInterface $attemptAt): string
    {
        if (! preg_match('/^[0-9]{1,22}$/D', $id)) {
            throw new SocialFailure('invalid_remote_post_reference');
        }
        $row = $this->http->request($this->key(), 'GET', '/2/tweets/'.$id, ['tweet.fields' => 'author_id,created_at,entities'], $account->encrypted_credentials['access_token'])['body']['data'] ?? [];
        $createdAt = strtotime($row['created_at'] ?? '');
        $text = $row['text'] ?? '';
        foreach ($row['entities']['urls'] ?? [] as $url) {
            if (($url['expanded_url'] ?? '') === $payload['url'] && is_string($url['url'] ?? null)) {
                $text = str_replace($url['url'], $payload['url'], $text);
            }
        }
        if (($row['id'] ?? null) !== $id || ($row['author_id'] ?? null) !== $account->remote_account_key
            || $text !== $this->format($payload) || $createdAt === false
            || $createdAt < $attemptAt->getTimestamp() - 5 || $createdAt > $attemptAt->getTimestamp() + 120) {
            throw new SocialFailure('remote_post_not_verified');
        }

        return 'https://x.com/i/status/'.$id;
    }

    private function format(array $payload): string
    {
        return trim($payload['text']."\n".$payload['url']);
    }
}
