<?php

namespace App\Services\Research;

use App\Models\ResearchSource;

class DiscoveryRegistry
{
    public function discover(ResearchSource $source): array
    {
        $response = app(SourceTransport::class)->fetch($source);
        $parsed = app(FeedParser::class)->parse($response['body'], $source->host);

        return $parsed + ['response_hash' => $response['response_hash'], 'simulated' => $response['simulated'], 'http_status' => $response['status']];
    }
}
