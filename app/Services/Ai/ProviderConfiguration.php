<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SiteConfigurationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProviderConfiguration
{
    public const DEFAULT_TASKS = [
        'draft' => 'News generation', 'rewrite' => 'Rewrite', 'translate' => 'Translation',
        'article_check' => 'Fact-check assistance', 'image' => 'Image generation', 'seo_optimize' => 'SEO optimization',
    ];

    public function defaults(): array
    {
        $site = app(SiteConfigurationService::class);
        $defaults = $site->getOperationalSetting('ai.editor_defaults');
        $defaults = is_array($defaults) ? $defaults : [];
        $legacy = $site->getOperationalSetting('ai.default_provider_id');
        if (! array_key_exists('draft', $defaults) && $legacy) {
            $provider = AiProvider::find($legacy);
            if ($provider) {
                $defaults['draft'] = ['id' => $provider->id, 'model' => $provider->model_identifier];
            }
        }

        return $defaults;
    }

    public function saveDefaults(array $choices, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        DB::transaction(function () use ($choices, $actor): void {
            $providers = AiProvider::whereIn('id', array_filter($choices))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $defaults = [];
            foreach (self::DEFAULT_TASKS as $task => $label) {
                $id = $choices[$task] ?? null;
                $defaults[$task] = null;
                if ($id === null) {
                    continue;
                }
                $provider = $providers->get((int) $id);
                $model = $task === 'image' ? config('ai.image_model') : $provider?->model_identifier;
                if (! $provider || ! $this->ready($provider) || ($task === 'image' && ! app(EditorImage::class)->available($provider, $model))) {
                    throw ValidationException::withMessages(['defaults.'.$task => 'Select a verified provider and supported model for '.$label.'.']);
                }
                $defaults[$task] = ['id' => $provider->id, 'model' => $model];
            }
            app(SiteConfigurationService::class)->upsertSetting('ai.editor_defaults', $defaults, ['group' => 'ai', 'value_type' => 'json', 'is_public' => false], $actor->id);
            app(AuditLogService::class)->record('ai.editor_defaults_saved', 'setting', null, ['tasks' => array_keys(array_filter($defaults))], $actor->id);
        }, 3);
    }

    public function disconnect(AiProvider $record, int $version, User $actor): bool
    {
        Gate::forUser($actor)->authorize('ai.manage');

        return DB::transaction(function () use ($record, $version, $actor): bool {
            $provider = AiProvider::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($provider->lock_version !== $version) {
                throw new DomainConflictException('Provider configuration changed. Reload before disconnecting.');
            }
            $this->invalidateWorkloadToken($provider);
            try {
                $revoked = app(ClaudeOAuth::class)->revoke($provider);
            } catch (AiOperationException) {
                $revoked = false;
            }
            $settings = $provider->settings_json;
            unset($settings['discovered_models']);
            $settings['connection'] = ['status' => 'DISCONNECTED'];
            $provider->update(['settings_json' => $settings, 'encrypted_credentials' => null, 'is_active' => false, 'lock_version' => $version + 1]);
            app(AuditLogService::class)->record('ai.provider_disconnected', 'ai_provider', $provider->id, ['remote_revoked' => $revoked], $actor->id);

            return $revoked;
        });
    }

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
            $auth = $data['auth_method'] ?? $provider->settings_json['auth_method'] ?? 'api_key';
            if (! in_array($auth, ['api_key', 'workload_identity', ClaudeOAuth::METHOD], true)
                || ($auth === 'workload_identity' && ! in_array($data['provider_key'], WorkloadIdentity::PROVIDERS, true))
                || ($auth === ClaudeOAuth::METHOD && $data['provider_key'] !== 'anthropic')) {
                throw ValidationException::withMessages(['auth_method' => 'Select an authentication method supported by this provider.']);
            }
            $previousAuth = $provider->settings_json['auth_method'] ?? 'api_key';
            if ($data['provider_key'] === 'local' && ! empty($data['api_key'])) {
                throw ValidationException::withMessages(['api_key' => 'Ollama on this host uses the loopback connection.']);
            }
            if ($previousAuth === ClaudeOAuth::METHOD && $auth !== $previousAuth && $provider->getRawOriginal('encrypted_credentials')) {
                throw ValidationException::withMessages(['auth_method' => 'Disconnect the linked Claude organization before switching authentication.']);
            }
            if ($auth !== 'api_key') {
                if (! empty($data['api_key'])) {
                    throw ValidationException::withMessages(['api_key' => 'Leave the API key empty for this authentication method.']);
                }
                if ($auth !== ClaudeOAuth::METHOD || $previousAuth !== $auth) {
                    $provider->encrypted_credentials = null;
                }
            } elseif (! empty($data['api_key'])) {
                $provider->encrypted_credentials = ['api_key' => $data['api_key']];
            }
            $hasCredential = match ($auth) {
                'workload_identity' => app(WorkloadIdentity::class)->available($data['provider_key']),
                ClaudeOAuth::METHOD => app(ClaudeOAuth::class)->available()
                    && ($provider->encrypted_credentials['binding'] ?? null) === app(ClaudeOAuth::class)->binding(),
                default => $data['provider_key'] === 'local' || ! empty($provider->encrypted_credentials['api_key']),
            };
            if ($data['is_active'] && (! $hasCredential || ! trim($data['model_identifier'] ?? ''))) {
                throw ValidationException::withMessages(['is_active' => 'Configure a credential and model before activating.']);
            }
            $this->invalidateWorkloadToken($provider);
            $provider->fill(['provider_key' => $data['provider_key'], 'display_name' => $data['display_name'], 'model_identifier' => $data['model_identifier'] ?? null, 'is_active' => $data['is_active'], 'daily_quota_limit' => $data['daily_quota_limit'], 'timeout_seconds' => $data['timeout_seconds']]);
            $provider->settings_json = ['endpoint' => $data['endpoint'], 'structured_output' => (bool) $data['structured_output'], 'max_output_tokens' => $data['max_output_tokens'], 'daily_token_limit' => $data['daily_token_limit'], 'max_concurrent' => $data['max_concurrent'], 'editorial_instructions' => $data['editorial_instructions'] ?? '', 'model_documentation_url' => $data['model_documentation_url'] ?? '', 'connection' => ['status' => 'NOT TESTED'], 'fallback_enabled' => false, 'retry_count' => 0, 'auth_method' => $auth, 'credential_source' => match ($auth) {
                'workload_identity' => 'host_workload_identity',
                ClaudeOAuth::METHOD => 'claude_linked_billing',
                default => $provider->provider_key === 'local' ? 'host_loopback' : 'encrypted_database',
            }];
            $provider->lock_version = ($provider->lock_version ?? 0) + 1;
            $provider->save();
            app(AuditLogService::class)->record('ai.provider_saved', 'ai_provider', $provider->id, ['provider' => $provider->provider_key, 'active' => $provider->is_active, 'auth_method' => $auth, 'credential_replaced' => ! empty($data['api_key'])], $actor->id);

            return $provider->refresh();
        });
    }

    public function fingerprint(AiProvider $provider): string
    {
        $credential = app(ClaudeOAuth::class)->usesOAuth($provider)
            ? app(ClaudeOAuth::class)->binding()
            : $provider->getRawOriginal('encrypted_credentials');
        $configuration = [$provider->provider_key, $provider->lock_version, $provider->model_identifier, $credential, $provider->settings_json['endpoint'] ?? '', $provider->settings_json['structured_output'] ?? false];
        if (($provider->settings_json['auth_method'] ?? '') === 'workload_identity') {
            $configuration[] = app(WorkloadIdentity::class)->identity($provider->provider_key);
        }

        return hash('sha256', json_encode($configuration, JSON_THROW_ON_ERROR));
    }

    public function invalidateWorkloadToken(AiProvider $provider): void
    {
        if ($provider->exists && ($provider->settings_json['auth_method'] ?? '') === 'workload_identity') {
            app(WorkloadIdentity::class)->forget($provider);
        }
    }

    public function status(AiProvider $provider): string
    {
        $status = $provider->settings_json['connection']['status'] ?? 'NOT TESTED';
        if (! $provider->is_active) {
            return $status === 'DISCONNECTED' ? $status : 'DISABLED';
        }
        if (! $this->endpointAvailable($provider)) {
            return 'ENDPOINT CONFIGURATION REQUIRED';
        }
        if (($provider->settings_json['auth_method'] ?? '') === 'workload_identity' && ! app(WorkloadIdentity::class)->available($provider->provider_key)) {
            return 'WORKLOAD IDENTITY UNAVAILABLE';
        }
        if (! app(AiTransport::class)->allowed()) {
            return 'LIVE REQUESTS DISABLED';
        }
        if (str_ends_with($status, 'VERIFIED') && ! $this->ready($provider)) {
            return 'VERIFICATION REQUIRED';
        }

        return $status;
    }

    public function ready(AiProvider $provider): bool
    {
        $connection = $provider->settings_json['connection'] ?? [];
        $expected = app(AiTransport::class)->testOnly() ? 'TEST ONLY — VERIFIED' : 'CONNECTED — VERIFIED';

        return app(AiTransport::class)->allowed()
            && $this->endpointAvailable($provider)
            && (($provider->settings_json['auth_method'] ?? '') !== 'workload_identity' || app(WorkloadIdentity::class)->available($provider->provider_key))
            && (! app(ClaudeOAuth::class)->usesOAuth($provider) || (app(ClaudeOAuth::class)->available() && $provider->getRawOriginal('encrypted_credentials')))
            && $provider->is_active && ($connection['status'] ?? '') === $expected && ($connection['fingerprint'] ?? '') === $this->fingerprint($provider);
    }

    private function endpointAvailable(AiProvider $provider): bool
    {
        $registry = app(ProviderRegistry::class);

        return $registry->available($provider->provider_key)
            && ($provider->settings_json['endpoint'] ?? '') === $registry->definition($provider->provider_key)['endpoint'];
    }
}
