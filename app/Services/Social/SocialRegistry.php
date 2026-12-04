<?php

namespace App\Services\Social;

final class SocialRegistry
{
    private const ADAPTERS = [
        'facebook' => FacebookPages::class,
        'x' => XPosts::class,
        'telegram' => TelegramChannels::class,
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
        return ['facebook' => 'Facebook Pages', 'x' => 'X', 'telegram' => 'Telegram channels'];
    }
}
