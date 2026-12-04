<?php

namespace App\Support;

final class PublicSocialProfile
{
    public static function valid(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || array_intersect(['user', 'pass', 'port', 'fragment'], array_keys($parts))) {
            return false;
        }
        $host = preg_replace('/^www\./', '', strtolower($parts['host'] ?? ''));
        $path = rtrim($parts['path'] ?? '', '/');
        if (isset($parts['query'])) {
            return $host === 'facebook.com' && $path === '/profile.php' && preg_match('/^id=[0-9]{1,30}$/D', $parts['query']) === 1;
        }
        $pattern = match ($host) {
            'facebook.com' => '~^/(?!dialog$|oauth$|login$|developers$|sharer$|share$)[A-Za-z0-9._-]+$~iD',
            'instagram.com', 'x.com', 'twitter.com', 'pinterest.com', 't.me' => '~^/(?!oauth$|login$|share$|intent$|apps$)[A-Za-z0-9._-]+$~iD',
            'threads.net', 'threads.com', 'tiktok.com' => '~^/@[A-Za-z0-9._-]+$~D',
            'youtube.com' => '~^/(?:@[A-Za-z0-9._-]+|(?:channel|c|user)/[A-Za-z0-9._-]+)$~D',
            'linkedin.com' => '~^/(?:company|in)/[A-Za-z0-9._-]+$~D',
            'bsky.app' => '~^/profile/[A-Za-z0-9.:-]+$~D',
            'reddit.com' => '~^/(?:r|user)/[A-Za-z0-9_-]+$~D',
            'discord.com' => '~^/channels/[0-9]+(?:/[0-9]+)?$~D',
            'whatsapp.com' => '~^/channel/[A-Za-z0-9]+$~D',
            default => null,
        };

        return $pattern !== null && preg_match($pattern, $path) === 1;
    }
}
