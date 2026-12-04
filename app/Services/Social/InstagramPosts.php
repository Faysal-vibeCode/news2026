<?php

namespace App\Services\Social;

final class InstagramPosts extends MetaContainerPosts
{
    public function key(): string
    {
        return 'instagram';
    }

    protected function scopes(): array
    {
        return ['instagram_business_basic', 'instagram_business_content_publish'];
    }

    protected function apiVersion(): string
    {
        $version = config('social.instagram.version');
        if (! is_string($version) || ! preg_match('/^v[0-9]{1,3}\.[0-9]{1,2}$/D', $version)) {
            throw new SocialFailure('provider_app_not_configured');
        }

        return '/'.$version;
    }

    protected function edges(): array
    {
        return ['media', 'media_publish'];
    }

    protected function refreshGrantType(): string
    {
        return 'ig_refresh_token';
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        return $this->authorization('https://www.instagram.com/oauth/authorize', $state, $redirect);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        [$client, $secret] = $this->appCredentials();
        $short = $this->http->request($this->key(), 'POST', '/oauth/access_token', [
            'client_id' => $client, 'client_secret' => $secret, 'grant_type' => 'authorization_code', 'redirect_uri' => $redirect, 'code' => $code,
        ], form: true, authHost: true)['body']['data'][0] ?? [];
        $id = $this->id($short['user_id'] ?? null);
        if (! is_string($short['permissions'] ?? null) || array_diff($this->scopes(), preg_split('/[\s,]+/', $short['permissions']))) {
            throw new SocialFailure('permission_denied');
        }
        $long = $this->http->request($this->key(), 'GET', '/access_token', [
            'grant_type' => 'ig_exchange_token', 'client_secret' => $secret, 'access_token' => $this->token($short['access_token'] ?? null),
        ])['body'];
        $credential = $this->longLivedToken($long);
        $verified = $this->verify($credential, $id);

        return [$id => ['name' => $verified['name'], 'credentials' => $credential]];
    }

    public function verify(array $credentials, string $destination): array
    {
        $token = $this->token($credentials['access_token'] ?? null);
        $id = $this->id($destination);
        $response = $this->http->request($this->key(), 'GET', $this->apiVersion().'/me', ['fields' => 'user_id,username'], $token)['body'];
        if ((string) ($response['user_id'] ?? '') !== $id || ! is_string($response['username'] ?? null)) {
            throw new SocialFailure('permission_denied');
        }
        $limit = $this->http->request($this->key(), 'GET', $this->apiVersion().'/'.$id.'/content_publishing_limit', ['fields' => 'quota_usage'], $token)['body']['data'][0] ?? [];
        if (! is_int($limit['quota_usage'] ?? null) || $limit['quota_usage'] < 0) {
            throw new SocialFailure('permission_denied');
        }

        return $this->grant($id, $response['username'], $credentials, (int) $credentials['expires_at']);
    }

    protected function container(array $payload): array
    {
        if (empty($payload['image_url'])) {
            throw new SocialFailure('provider_requires_image');
        }
        $data = ['image_url' => $payload['image_url'], 'caption' => SocialCaption::withLink($payload)];
        if (! empty($payload['image_alt'])) {
            $data['alt_text'] = $payload['image_alt'];
        }
        if ($payload['image_generated'] ?? false) {
            $data['is_ai_generated'] = true;
        }

        return $data;
    }
}
