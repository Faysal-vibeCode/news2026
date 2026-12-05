<?php

return [
    'live_requests_enabled' => env('AI_LIVE_REQUESTS_ENABLED', false),
    'allow_test_transport' => false,
    'image_model' => 'gpt-image-1',
    'queue_connection' => env('AI_QUEUE_CONNECTION', 'sync'),
    'max_response_bytes' => 262144,
    'prompt_version' => 'news-evidence-v1',
    'providers' => [
        'openai' => ['name' => 'OpenAI', 'endpoint' => 'https://api.openai.com/v1', 'protocol' => 'responses', 'path' => '/responses', 'documentation' => 'https://developers.openai.com/api/docs/'],
        'anthropic' => ['name' => 'Anthropic Claude', 'endpoint' => 'https://api.anthropic.com/v1', 'protocol' => 'messages', 'path' => '/messages', 'documentation' => 'https://platform.claude.com/docs/'],
        'gemini' => ['name' => 'Google Gemini', 'endpoint' => 'https://generativelanguage.googleapis.com/v1beta', 'protocol' => 'gemini', 'documentation' => 'https://ai.google.dev/gemini-api/docs'],
        'xai' => ['name' => 'xAI Grok', 'endpoint' => 'https://api.x.ai/v1', 'protocol' => 'responses', 'path' => '/responses', 'documentation' => 'https://docs.grok.com/developers/'],
        'perplexity' => ['name' => 'Perplexity', 'endpoint' => 'https://api.perplexity.ai/v1', 'protocol' => 'responses', 'path' => '/agent', 'documentation' => 'https://docs.perplexity.ai/'],
    ],
];
