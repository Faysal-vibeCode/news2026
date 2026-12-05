<?php

namespace App\Support;

use App\Exceptions\AiOperationException;
use App\Services\Research\SourceUrl;

final class PublicSource
{
    public static function url(string $value): ?string
    {
        try {
            $url = app(SourceUrl::class)->normalize($value);
        } catch (AiOperationException) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $siteHost = parse_url(PublicUrl::origin() ?? '', PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        if ($host === $siteHost && (! PublicUrl::safePath($path)
            || preg_match('~\A/(?:admin|api|storage|up)(?:/|$)~i', rawurldecode($path)))) {
            return null;
        }

        return $url;
    }
}
