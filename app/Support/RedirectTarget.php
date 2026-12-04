<?php

namespace App\Support;

/**
 * Validates internal post-login redirect destinations against open-redirect vectors.
 */
final class RedirectTarget
{
    /**
     * Allow only clean relative paths inside the /admin namespace; otherwise fall back to /admin.
     */
    public static function safeAdminPath(?string $candidate, string $fallback = '/admin'): string
    {
        $trimmed = InputSanitizer::trimNullable($candidate);
        if ($trimmed === null) {
            return $fallback;
        }

        if (str_contains($trimmed, '\\') || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return $fallback;
        }

        $parsed = parse_url($trimmed);
        if ($parsed === false) {
            return $fallback;
        }

        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (! is_string($appHost) || ! isset($parsed['host']) || strcasecmp($parsed['host'], $appHost) !== 0) {
                return $fallback;
            }
        }

        $path = $parsed['path'] ?? '';
        if (! is_string($path) || str_starts_with($path, '//') || ! preg_match('#^/admin(?:/.*)?$#', $path)) {
            return $fallback;
        }

        if (in_array($path, ['/admin/login', '/admin/logout'], true)) {
            return $fallback;
        }

        return isset($parsed['query']) ? $path.'?'.$parsed['query'] : $path;
    }
}
