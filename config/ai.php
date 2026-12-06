<?php

return [
    'live_requests_enabled' => env('AI_LIVE_REQUESTS_ENABLED', false),
    'allow_test_transport' => false,
    'openai_workload' => [
        'enabled' => env('AI_OPENAI_WORKLOAD_ENABLED', false),
        'identity_provider_id' => env('AI_OPENAI_IDENTITY_PROVIDER_ID'),
        'service_account_id' => env('AI_OPENAI_SERVICE_ACCOUNT_ID'),
        'subject_token_file' => env('AI_OPENAI_SUBJECT_TOKEN_FILE'),
    ],
    'anthropic_workload' => [
        'enabled' => env('AI_ANTHROPIC_WORKLOAD_ENABLED', false),
        'federation_rule_id' => env('AI_ANTHROPIC_FEDERATION_RULE_ID'),
        'organization_id' => env('AI_ANTHROPIC_ORGANIZATION_ID'),
        'workspace_id' => env('AI_ANTHROPIC_WORKSPACE_ID'),
        'service_account_id' => env('AI_ANTHROPIC_SERVICE_ACCOUNT_ID'),
        'subject_token_file' => env('AI_ANTHROPIC_SUBJECT_TOKEN_FILE'),
    ],
    'claude_oauth' => [
        'enabled' => env('AI_CLAUDE_OAUTH_ENABLED', false),
        'client_id' => env('AI_CLAUDE_OAUTH_CLIENT_ID'),
        'user_profile_id' => env('AI_CLAUDE_OAUTH_USER_PROFILE_ID'),
        'assertion_file' => env('AI_CLAUDE_OAUTH_ASSERTION_FILE'),
    ],
    'local_enabled' => env('AI_LOCAL_OLLAMA_ENABLED', false),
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
        'openrouter' => ['name' => 'OpenRouter', 'endpoint' => 'https://openrouter.ai/api/v1', 'protocol' => 'chat', 'path' => '/chat/completions', 'documentation' => 'https://openrouter.ai/docs/'],
        'omnirouter' => ['name' => 'OmniRouter', 'endpoint' => 'https://omnirouter.app/api/v1', 'protocol' => 'chat', 'path' => '/chat/completions', 'documentation' => 'https://omnirouter.app/docs'],
        'local' => ['name' => 'Ollama', 'endpoint' => 'http://127.0.0.1:11434/v1', 'protocol' => 'chat', 'path' => '/chat/completions', 'documentation' => 'https://docs.ollama.com/api/openai-compatibility'],
        'custom' => ['name' => 'Custom API', 'endpoint' => env('AI_APPROVED_CUSTOM_ENDPOINT'), 'protocol' => 'chat', 'path' => '/chat/completions'],
    ],
];
