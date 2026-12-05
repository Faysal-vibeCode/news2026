<?php

namespace App\Support;

final class PublicSocialProfile
{
    public const PLATFORMS = [
        'facebook' => ['Facebook', 'f', ['facebook.com']],
        'instagram' => ['Instagram', '◎', ['instagram.com']],
        'x' => ['X', 'X', ['x.com', 'twitter.com']],
        'pinterest' => ['Pinterest', 'P', ['pinterest.com']],
        'telegram' => ['Telegram', '➤', ['t.me']],
        'threads' => ['Threads', '@', ['threads.net', 'threads.com']],
        'tiktok' => ['TikTok', '♪', ['tiktok.com']],
        'youtube' => ['YouTube', '▶', ['youtube.com']],
        'linkedin' => ['LinkedIn', 'in', ['linkedin.com']],
        'github' => ['GitHub', 'GH', ['github.com']],
        'bluesky' => ['Bluesky', 'B', ['bsky.app']],
        'reddit' => ['Reddit', 'R', ['reddit.com']],
        'discord' => ['Discord', 'D', ['discord.com']],
        'whatsapp' => ['WhatsApp', 'W', ['whatsapp.com']],
    ];

    public static function platform(string $url): ?string
    {
        if (! self::valid($url)) {
            return null;
        }
        $host = preg_replace('/^www\./', '', strtolower(parse_url($url, PHP_URL_HOST)));
        foreach (self::PLATFORMS as $key => $definition) {
            if (in_array($host, $definition[2], true)) {
                return $key;
            }
        }

        return null;
    }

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
            'github.com' => '~^/(?!about$|apps$|collections$|contact$|enterprise$|explore$|features$|login$|marketplace$|new$|notifications$|orgs$|pricing$|search$|settings$|signup$|sponsors$|topics$|trending$)[a-z0-9](?:[a-z0-9-]{0,37}[a-z0-9])?$~iD',
            'bsky.app' => '~^/profile/[A-Za-z0-9.:-]+$~D',
            'reddit.com' => '~^/(?:r|user)/[A-Za-z0-9_-]+$~D',
            'discord.com' => '~^/channels/[0-9]+(?:/[0-9]+)?$~D',
            'whatsapp.com' => '~^/channel/[A-Za-z0-9]+$~D',
            default => null,
        };

        return $pattern !== null && preg_match($pattern, $path) === 1;
    }
}
