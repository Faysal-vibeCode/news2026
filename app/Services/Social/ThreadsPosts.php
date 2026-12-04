<?php

namespace App\Services\Social;

final class ThreadsPosts extends MetaContainerPosts
{
    public function key(): string
    {
        return 'threads';
    }

    protected function scopes(): array
    {
        return ['threads_basic', 'threads_content_publish'];
    }

    protected function apiVersion(): string
    {
        return '/v1.0';
    }

    protected function edges(): array
    {
        return ['threads', 'threads_publish'];
    }

    protected function refreshGrantType(): string
    {
        return 'th_refresh_token';
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        return $this->authorization('https://threads.com/oauth/authorize', $state, $redirect);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        [$client, $secret] = $this->appCredentials();
        $short = $this->http->request($this->key(), 'POST', '/oauth/access_token', [
            'client_id' => $client, 'client_secret' => $secret, 'grant_type' => 'authorization_code', 'redirect_uri' => $redirect, 'code' => $code,
        ], form: true)['body'];
        $id = $this->id($short['user_id'] ?? null);
        $long = $this->http->request($this->key(), 'GET', '/access_token', [
            'grant_type' => 'th_exchange_token', 'client_secret' => $secret, 'access_token' => $this->token($short['access_token'] ?? null),
        ])['body'];
        $credential = $this->longLivedToken($long);
        $verified = $this->verify($credential, $id);

        return [$id => ['name' => $verified['name'], 'credentials' => $credential]];
    }

    public function verify(array $credentials, string $destination): array
    {
        [$client, $secret] = $this->appCredentials();
        $token = $this->token($credentials['access_token'] ?? null);
        $debug = $this->http->request($this->key(), 'GET', '/v1.0/debug_token', [
            'access_token' => 'TH|'.$client.'|'.$secret, 'input_token' => $token,
        ])['body']['data'] ?? [];
        if (($debug['is_valid'] ?? false) !== true || ($debug['type'] ?? '') !== 'USER'
            || ! is_array($debug['scopes'] ?? null) || array_diff($this->scopes(), $debug['scopes'])
            || (string) ($debug['user_id'] ?? '') !== $this->id($destination)) {
            throw new SocialFailure('permission_denied');
        }
        $profile = $this->http->request($this->key(), 'GET', '/v1.0/me', ['fields' => 'id,username'], $token)['body'];
        if ((string) ($profile['id'] ?? '') !== $destination || ! is_string($profile['username'] ?? null)) {
            throw new SocialFailure('permission_denied');
        }
        $expiry = min((int) $credentials['expires_at'], (int) ($debug['expires_at'] ?? 0));
        if (($debug['data_access_expires_at'] ?? 0) > 0) {
            $expiry = min($expiry, (int) $debug['data_access_expires_at']);
        }

        return $this->grant($destination, $profile['username'], $credentials, $expiry);
    }

    protected function container(array $payload): array
    {
        $text = SocialCaption::withLink($payload);
        if (strlen($text) > 500) {
            $text = SocialCaption::withLink(array_replace($payload, ['text' => '']));
        }
        if (strlen($text) > 500) {
            throw new SocialFailure('provider_payload_too_long');
        }
        $data = ['media_type' => isset($payload['image_url']) ? 'IMAGE' : 'TEXT', 'text' => $text];
        if (isset($payload['image_url'])) {
            $data += ['image_url' => $payload['image_url'], 'alt_text' => $payload['image_alt'] ?? ''];
        }
        if ($payload['contains_generated_content'] ?? false) {
            $data['is_made_with_ai'] = true;
        }

        return $data;
    }
}
