<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;

class ProviderRegistry
{
    public function available(string $key): bool
    {
        if ($key === 'local') {
            return config('ai.local_enabled') === true
                && config('ai.providers.local.endpoint') === 'http://127.0.0.1:11434/v1';
        }
        if ($key === 'custom') {
            $endpoint = config('ai.providers.custom.endpoint');

            return is_string($endpoint) && strlen($endpoint) <= 255
                && preg_match('~^https://(?:[a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}(?:/[a-zA-Z0-9_-]+)+$~D', $endpoint);
        }

        return isset(config('ai.providers')[$key]);
    }

    public function configuredDefinitions(): array
    {
        return array_filter(config('ai.providers'), fn ($key) => $this->available($key), ARRAY_FILTER_USE_KEY);
    }

    public function definition(string $key): array
    {
        return config('ai.providers.'.$key) ?? throw new AiOperationException('UNKNOWN PROVIDER');
    }

    public function validateEndpoint(string $key, string $endpoint): void
    {
        if (! $this->available($key) || $endpoint !== $this->definition($key)['endpoint']) {
            throw new AiOperationException('UNAPPROVED ENDPOINT');
        }
    }

    public function adapter(AiProvider $provider): ProviderAdapter
    {
        $this->validateEndpoint($provider->provider_key, $provider->settings_json['endpoint'] ?? '');

        return app(ProviderAdapter::class);
    }
}
