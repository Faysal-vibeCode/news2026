<?php

namespace App\Services\Research;

use App\Exceptions\AiOperationException;
use App\Services\Ai\AiTransport;

class SourceUrl
{
    public function normalize(string $url, ?string $host = null): string
    {
        if (strlen($url) > 1000 || preg_match('/[\\x00-\\x20\\x7f\\\\]/', $url) || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i', $url)) {
            throw new AiOperationException('UNSAFE SOURCE URL');
        }
        $p = parse_url($url);
        $name = strtolower($p['host'] ?? '');
        if (! $p || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || isset($p['port']) && $p['port'] !== 443 || ! preg_match('/^(?=.{1,190}$)(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/D', $name) || filter_var($name, FILTER_VALIDATE_IP) || $host !== null && $host !== $name) {
            throw new AiOperationException('UNAPPROVED SOURCE HOST');
        }
        $path = $p['path'] ?? '/';
        if (preg_match('#(?:^|/)(?:\.|%2e){1,2}(?:/|$)#i', $path)) {
            throw new AiOperationException('UNSAFE SOURCE PATH');
        }
        $query = [];
        foreach (explode('&', $p['query'] ?? '') as $part) {
            $parameter = strtolower(rawurldecode(explode('=', $part, 2)[0]));
            if (preg_match('/(?:^|[_-])(?:key|token|secret|auth|authorization|password|signature|credential|apikey|accesskey)(?:$|[_-])/', $parameter)) {
                throw new AiOperationException('SOURCE CREDENTIALS NOT PERMITTED');
            }
            if ($part !== '' && ! preg_match('/^(?:utm_[^=]*|fbclid|gclid)=/i', $part)) {
                $query[] = $part;
            }
        }
        sort($query, SORT_STRING);

        return 'https://'.$name.$path.($query ? '?'.implode('&', $query) : '');
    }

    public function addresses(string $host): array
    {
        return app(AiTransport::class)->publicIps($host);
    }
}
