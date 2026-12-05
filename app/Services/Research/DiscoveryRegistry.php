<?php

namespace App\Services\Research;

use App\Models\ResearchSource;

class DiscoveryRegistry
{
    public function availability(): array
    {
        $feedStatus = app(SourceTransport::class)->testOnly()
            ? 'Isolated fixture'
            : (config('research.retrieval_enabled') === true ? 'Enabled for approved feeds' : 'Disabled in this environment');

        return [
            ['name' => 'Approved RSS / Atom feeds', 'status' => $feedStatus, 'detail' => 'Supply a public publisher feed and record approval in Research Sources.'],
            ['name' => 'Direct source references', 'status' => 'Available', 'detail' => 'Editors provide the URL and reviewed excerpt in the article.'],
            ['name' => 'Google Custom Search', 'status' => 'Unavailable', 'detail' => 'Closed to new customers with a January 2027 transition for existing customers.'],
            ['name' => 'Yahoo web search', 'status' => 'Unavailable', 'detail' => 'No authorized public search API established for this application.'],
            ['name' => 'Bing Search', 'status' => 'Unavailable', 'detail' => 'Standalone Bing Search APIs retired. Microsoft grounding has separate usage restrictions.'],
        ];
    }

    public function discover(ResearchSource $source): array
    {
        $response = app(SourceTransport::class)->fetch($source);
        $parsed = app(FeedParser::class)->parse($response['body'], $source->host);

        return $parsed + ['response_hash' => $response['response_hash'], 'simulated' => $response['simulated'], 'http_status' => $response['status']];
    }
}
