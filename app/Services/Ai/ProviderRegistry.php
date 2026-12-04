<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;

class ProviderRegistry
{
    public function definition(string $key): array
    {
        return config('ai.providers.'.$key) ?? throw new AiOperationException('UNKNOWN PROVIDER');
    }

    public function validateEndpoint(string $key, string $endpoint): void
    {
        if ($endpoint !== $this->definition($key)['endpoint']) {
            throw new AiOperationException('UNAPPROVED ENDPOINT');
        }
    }

    public function adapter(AiProvider $provider): ProviderAdapter
    {
        $this->validateEndpoint($provider->provider_key, $provider->settings_json['endpoint'] ?? '');

        return app(ProviderAdapter::class);
    }
}
