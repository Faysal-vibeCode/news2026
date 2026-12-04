<?php

namespace App\Services\Ai;

use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProviderConfiguration
{
    public function save(?AiProvider $record, array $data, User $actor): AiProvider
    {
        Gate::forUser($actor)->authorize('ai.manage');
        app(ProviderRegistry::class)->validateEndpoint($data['provider_key'], $data['endpoint']);

        return DB::transaction(function () use ($record, $data, $actor) {
            $provider = $record ? AiProvider::whereKey($record->id)->lockForUpdate()->firstOrFail() : new AiProvider;
            if ($provider->exists && $provider->lock_version !== (int) $data['version']) {
                throw new DomainConflictException('Provider configuration changed. Reload before saving.');
            }
            if ($provider->exists && $provider->provider_key !== $data['provider_key']) {
                throw ValidationException::withMessages(['provider_key' => 'A configured provider identity cannot be changed.']);
            }
            if (! empty($data['api_key'])) {
                $provider->encrypted_credentials = ['api_key' => $data['api_key']];
            }
            if ($data['is_active'] && (! $provider->encrypted_credentials || ! trim($data['model_identifier'] ?? ''))) {
                throw ValidationException::withMessages(['is_active' => 'Configure a credential and model before activating.']);
            }
            $provider->fill(['provider_key' => $data['provider_key'], 'display_name' => $data['display_name'], 'model_identifier' => $data['model_identifier'] ?? null, 'is_active' => $data['is_active'], 'daily_quota_limit' => $data['daily_quota_limit'], 'timeout_seconds' => $data['timeout_seconds']]);
            $provider->settings_json = ['endpoint' => $data['endpoint'], 'structured_output' => (bool) $data['structured_output'], 'max_output_tokens' => $data['max_output_tokens'], 'daily_token_limit' => $data['daily_token_limit'], 'max_concurrent' => $data['max_concurrent'], 'editorial_instructions' => $data['editorial_instructions'] ?? '', 'model_documentation_url' => $data['model_documentation_url'] ?? '', 'connection' => ['status' => 'NOT TESTED'], 'fallback_enabled' => false, 'retry_count' => 0, 'credential_source' => 'encrypted_database'];
            $provider->lock_version = ($provider->lock_version ?? 0) + 1;
            $provider->save();
            app(AuditLogService::class)->record('ai.provider_saved', 'ai_provider', $provider->id, ['provider' => $provider->provider_key, 'active' => $provider->is_active, 'credential_replaced' => ! empty($data['api_key'])], $actor->id);

            return $provider->refresh();
        });
    }

    public function fingerprint(AiProvider $provider): string
    {
        return hash('sha256', json_encode([$provider->provider_key, $provider->lock_version, $provider->model_identifier, $provider->getRawOriginal('encrypted_credentials'), $provider->settings_json['endpoint'] ?? '', $provider->settings_json['structured_output'] ?? false], JSON_THROW_ON_ERROR));
    }

    public function ready(AiProvider $provider): bool
    {
        $connection = $provider->settings_json['connection'] ?? [];
        $expected = app(AiTransport::class)->testOnly() ? 'TEST ONLY — VERIFIED' : 'CONNECTED — VERIFIED';

        return $provider->is_active && ($connection['status'] ?? '') === $expected && ($connection['fingerprint'] ?? '') === $this->fingerprint($provider);
    }
}
