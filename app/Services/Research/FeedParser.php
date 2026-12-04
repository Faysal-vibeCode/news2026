<?php

namespace App\Services\Research;

use App\Exceptions\AiOperationException;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;

class FeedParser
{
    public function plain(string $html, int $length = 1500): string
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($dom);
            foreach ($xpath->query('//script|//style|//iframe|//object|//noscript|//svg|//form') as $node) {
                $node->parentNode->removeChild($node);
            }
            $text = preg_replace('/\s+/u', ' ', $dom->textContent) ?? '';

            return mb_substr(trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $text) ?? ''), 0, $length);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function date(string $value): ?CarbonImmutable
    {
        if ($value === '' || strlen($value) > 100 || ! preg_match('/^(?:\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})|(?:[A-Za-z]{3},\s*)?\d{1,2}\s+[A-Za-z]{3}\s+\d{4}\s+\d{2}:\d{2}(?::\d{2})?\s+(?:[+-]\d{4}|GMT|UTC))$/D', trim($value))) {
            return null;
        }
        try {
            $date = CarbonImmutable::parse($value)->utc();
            $errors = \DateTimeImmutable::getLastErrors();
            if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
                return null;
            }

            return $date->year >= 1990 && $date->lessThanOrEqualTo(now()->utc()->addMinutes(5)) ? $date : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function parse(string $xml, string $host): array
    {
        if (strlen($xml) > config('research.max_bytes') || ! mb_check_encoding($xml, 'UTF-8') || str_contains($xml, "\0") || preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i', $xml)) {
            throw new AiOperationException('UNSAFE SOURCE XML');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument;
            $dom->resolveExternals = false;
            $dom->substituteEntities = false;
            if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS) || $dom->doctype || $dom->getElementsByTagName('*')->length > 6000) {
                throw new AiOperationException('INVALID SOURCE XML');
            }
            $xpath = new DOMXPath($dom);
            $atom = $dom->documentElement->localName === 'feed' && $dom->documentElement->namespaceURI === 'http://www.w3.org/2005/Atom';
            if ($atom) {
                $xpath->registerNamespace('a', 'http://www.w3.org/2005/Atom');
                $nodes = $xpath->query('/a:feed/a:entry');
            } elseif ($dom->documentElement->tagName === 'rss' && $dom->documentElement->getAttribute('version') === '2.0') {
                $nodes = $xpath->query('/rss/channel/item');
            } else {
                throw new AiOperationException('UNSUPPORTED FEED FORMAT');
            }
            $items = [];
            $skipped = 0;
            foreach ($nodes as $index => $node) {
                if ($index >= config('research.max_items')) {
                    break;
                }
                $value = fn ($query) => trim($xpath->evaluate('string('.$query.')', $node));
                $url = $atom ? $value('a:link[not(@rel) or @rel="alternate"]/@href') : $value('link');
                try {
                    $url = app(SourceUrl::class)->normalize($url, $host);
                } catch (AiOperationException) {
                    $skipped++;

                    continue;
                }
                $title = $this->plain($value($atom ? 'a:title' : 'title'), 500);
                $excerpt = $this->plain($value($atom ? 'a:summary' : 'description'));
                if ($title === '' || $excerpt === '') {
                    $skipped++;

                    continue;
                }
                $published = $this->date($value($atom ? 'a:published' : 'pubDate'));
                $updated = $atom ? $this->date($value('a:updated')) : null;
                $origin = $atom ? $value('a:source/a:id') : $value('source/@url');
                $items[] = ['url' => $url, 'url_hash' => hash('sha256', $url), 'title' => $title, 'excerpt' => $excerpt, 'content_hash' => hash('sha256', mb_strtolower($excerpt)), 'story_hash' => $this->storyHash($title), 'published_at' => $published, 'updated_source_at' => $updated, 'flags_json' => array_values(array_filter([! $published ? 'publication_date_missing_or_invalid' : null, $published && $published->lessThan(now()->utc()->subDays(30)) ? 'older_than_30_days' : null, $origin !== '' ? 'syndication_declared' : null])), 'origin' => mb_substr($origin, 0, 500)];
            }

            return ['items' => $items, 'skipped' => $skipped, 'format' => $atom ? 'atom' : 'rss2', 'truncated' => $nodes->length > config('research.max_items')];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function storyHash(string $title): string
    {
        return hash('sha256', preg_replace('/[^\pL\pN]+/u', '', mb_strtolower($title)) ?? '');
    }
}
