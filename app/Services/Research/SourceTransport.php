<?php

namespace App\Services\Research;

use App\Exceptions\AiOperationException;
use App\Models\ResearchSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SourceTransport
{
    public function testOnly(): bool
    {
        return app()->environment(['testing', 'local']) && config('research.allow_test_transport') === true && DB::connection()->getDatabaseName() === 'news_app_test';
    }

    public function enabled(): void
    {
        if (! $this->testOnly() && config('research.retrieval_enabled') !== true) {
            throw new AiOperationException('PUBLIC SOURCE RETRIEVAL DISABLED');
        }
    }

    public function fetch(ResearchSource $source): array
    {
        $this->enabled();
        $url = app(SourceUrl::class)->normalize($source->feed_url, $source->host);
        $robots = $this->get('https://'.$source->host.'/robots.txt', $source->host, true);
        $target = (parse_url($url, PHP_URL_PATH) ?: '/').(($query = parse_url($url, PHP_URL_QUERY)) !== null ? '?'.$query : '');
        if ($robots['status'] !== 404 && ! $this->permitted($robots['body'], $target)) {
            throw new AiOperationException('ROBOTS ACCESS DISALLOWED');
        }
        $result = $this->get($url, $source->host);

        return $result + ['simulated' => $this->testOnly(), 'url' => $url, 'response_hash' => hash('sha256', $result['body'])];
    }

    private function get(string $url, string $host, bool $robots = false): array
    {
        $limit = $robots ? 65536 : config('research.max_bytes');
        $options = ['allow_redirects' => false, 'verify' => true, 'cookies' => false, 'connect_timeout' => 5, 'timeout' => config('research.timeout'), 'on_headers' => function ($r) use ($limit): void {
            if ((int) $r->getHeaderLine('Content-Length') > $limit) {
                throw new AiOperationException('SOURCE RESPONSE TOO LARGE');
            }
        }, 'progress' => function ($total, $downloaded) use ($limit): void {
            if ($downloaded > $limit) {
                throw new AiOperationException('SOURCE RESPONSE TOO LARGE');
            }
        }];
        if (! $this->testOnly()) {
            $ip = app(SourceUrl::class)->addresses($host)[0];
            $options['curl'] = [CURLOPT_RESOLVE => [$host.':443:'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)], CURLOPT_PROXY => ''];
        }
        try {
            $r = Http::withHeaders(['User-Agent' => config('research.user_agent'), 'Accept' => $robots ? 'text/plain' : 'application/rss+xml, application/atom+xml, application/xml, text/xml'])->withOptions($options)->get($url);
            if ($robots && $r->status() === 404) {
                return ['status' => 404, 'body' => ''];
            }
            if (! $r->successful()) {
                throw new AiOperationException($r->redirect() ? 'SOURCE REDIRECT REJECTED' : ($r->status() === 429 ? 'SOURCE RATE LIMITED' : 'SOURCE UNAVAILABLE'));
            }
            if (strlen($r->body()) > $limit || ! preg_match($robots ? '#^text/plain(?:;|$)#i' : '#^(?:application/(?:rss\+xml|atom\+xml|xml)|text/xml)(?:;|$)#i', $r->header('Content-Type'))) {
                throw new AiOperationException('UNSAFE SOURCE RESPONSE');
            }

            return ['body' => $r->body(), 'status' => $r->status()];
        } catch (AiOperationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new AiOperationException('SOURCE TRANSPORT FAILED');
        }
    }

    public function permitted(string $text, string $path): bool
    {
        // Conservative policy: any applicable deny wins. Unsupported directives fail closed.
        $groups = [];
        $agents = [];
        $rules = [];
        $hasRules = false;
        foreach (preg_split('/\r?\n/', $text) as $line) {
            $line = trim(explode('#', $line, 2)[0]);
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode(':', $line, 2));
            $key = strtolower($key);
            if ($key === 'user-agent') {
                if ($hasRules) {
                    $groups[] = [$agents, $rules];
                    $agents = [];
                    $rules = [];
                    $hasRules = false;
                }
                $agents[] = strtolower(explode('/', $value, 2)[0]);
            } else {
                $hasRules = true;
                $rules[] = [$key, $value];
            }
        }
        $groups[] = [$agents, $rules];
        foreach ($groups as [$agents, $rules]) {
            if (! in_array('*', $agents, true) && ! in_array('newsresearchbot', $agents, true)) {
                continue;
            }
            foreach ($rules as [$key, $value]) {
                if ($key === 'crawl-delay' || $key === 'request-rate') {
                    return false;
                }
                if ($key !== 'disallow' || $value === '') {
                    continue;
                }
                foreach ([$value, rawurldecode($value)] as $rule) {
                    $pattern = str_replace(['\\*', '\\$'], ['.*', '$'], preg_quote($rule, '#'));
                    if (preg_match('#^'.$pattern.'#i', $path) || preg_match('#^'.$pattern.'#i', rawurldecode($path))) {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
