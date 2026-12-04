<?php

return [
    'retrieval_enabled' => env('RESEARCH_RETRIEVAL_ENABLED', false),
    'allow_test_transport' => false,
    'queue_connection' => env('RESEARCH_QUEUE_CONNECTION', 'sync'),
    'max_bytes' => 524288,
    'max_items' => 30,
    'timeout' => 15,
    'daily_requests' => 20,
    'user_agent' => 'NewsResearchBot/1.0',
];
