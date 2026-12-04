<?php

namespace App\Services\Social;

final class SocialRegistry
{
    private const ADAPTERS = [
        'facebook' => FacebookPages::class,
        'x' => XPosts::class,
        'telegram' => TelegramChannels::class,
        'instagram' => InstagramPosts::class,
        'threads' => ThreadsPosts::class,
        'linkedin' => LinkedInPosts::class,
        'pinterest' => PinterestPins::class,
    ];

    public function adapter(string $key): SocialProvider
    {
        $class = self::ADAPTERS[$key] ?? throw new SocialFailure('unsupported_provider');

        return app($class);
    }

    public function oauth(string $key): OAuthProvider
    {
        $adapter = $this->adapter($key);
        if (! $adapter instanceof OAuthProvider) {
            throw new SocialFailure('oauth_unsupported');
        }

        return $adapter;
    }

    public function platforms(): array
    {
        return [
            'facebook' => 'Facebook Pages', 'x' => 'X', 'telegram' => 'Telegram channels',
            'instagram' => 'Instagram', 'threads' => 'Threads',
            'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest',
        ];
    }

    public function oauthPlatforms(): array
    {
        return array_filter(array_keys(self::ADAPTERS), fn ($key) => is_a(self::ADAPTERS[$key], OAuthProvider::class, true));
    }

    public function supportsImage(string $key): bool
    {
        return in_array($key, ['facebook', 'telegram', 'instagram', 'threads', 'pinterest'], true)
            || $key === 'x' && config('social.x.media_enabled');
    }

    public function requiresImage(string $key): bool
    {
        return in_array($key, ['instagram', 'pinterest'], true);
    }

    public function supportsRefresh(string $key): bool
    {
        return isset(self::ADAPTERS[$key]) && is_a(self::ADAPTERS[$key], RefreshableSocialProvider::class, true);
    }
}
