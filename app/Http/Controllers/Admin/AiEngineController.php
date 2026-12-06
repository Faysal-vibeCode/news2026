<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOperationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ai\GenerateDraftRequest;
use App\Http\Requests\Admin\Ai\SaveProviderRequest;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Category;
use App\Services\Ai\AiEngine;
use App\Services\Ai\AiTransport;
use App\Services\Ai\ClaudeOAuth;
use App\Services\Ai\ProviderConfiguration;
use App\Services\Ai\ProviderRegistry;
use App\Services\SiteConfigurationService;
use App\Support\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AiEngineController extends Controller
{
    private const CONNECTION_TABS = [
        'keys' => 'API Key', 'local' => 'Local', 'sso' => 'SSO Login',
        'openrouter' => 'OpenRouter', 'urls' => 'URLs and API',
    ];

    private const KEY_PROVIDERS = ['openai', 'anthropic', 'gemini', 'xai', 'perplexity'];

    public function index(Request $request, ProviderRegistry $registry)
    {
        $tab = $request->validate(['tab' => ['sometimes', Rule::in(array_keys(self::CONNECTION_TABS))]])['tab'] ?? 'keys';
        $providers = AiProvider::orderBy('provider_key')->get()->keyBy('provider_key');

        return view('admin.ai.providers', [
            'tab' => $tab, 'tabs' => self::CONNECTION_TABS, 'providers' => $providers,
            'definitions' => $registry->configuredDefinitions(),
            'testOnly' => app(AiTransport::class)->testOnly(), 'defaults' => app(ProviderConfiguration::class)->defaults(),
        ]);
    }

    public function quickConnect(Request $request, ProviderConfiguration $configuration, ProviderRegistry $registry, AiEngine $engine)
    {
        $tab = $request->validate(['tab' => ['required', Rule::in(['keys', 'local', 'openrouter', 'urls'])]])['tab'];
        $keys = match ($tab) {
            'keys' => self::KEY_PROVIDERS, 'urls' => ['custom'], default => [$tab],
        };
        $data = $request->validate([
            'endpoint' => ['prohibited'],
            'api_key' => ['nullable', 'array:'.implode(',', $keys)],
            'api_key.*' => ['nullable', 'string', 'min:8', 'max:512', 'regex:/^[\x21-\x7E]+$/D'],
            'model' => ['nullable', 'array:'.implode(',', $keys)],
            'model.*' => ['nullable', 'string', 'max:120', 'regex:#^[A-Za-z0-9][A-Za-z0-9_./:-]*$#D', 'not_regex:/\.\./'],
            'version' => ['nullable', 'array:'.implode(',', $keys)],
            'version.*' => ['nullable', 'integer', 'min:1'],
        ]);

        $saved = DB::transaction(function () use ($data, $keys, $request, $configuration, $registry): array {
            $saved = [];
            foreach ($keys as $key) {
                $secret = $data['api_key'][$key] ?? null;
                $newModel = $data['model'][$key] ?? null;
                if ($secret === null && $newModel === null) {
                    continue;
                }
                if (! $registry->available($key)) {
                    throw ValidationException::withMessages(['model.'.$key => 'This endpoint needs host configuration.']);
                }
                $provider = AiProvider::where('provider_key', $key)->lockForUpdate()->first();
                $version = $data['version'][$key] ?? null;
                if (($provider?->lock_version ?? null) !== ($version === null ? null : (int) $version)) {
                    throw ValidationException::withMessages(['model.'.$key => 'Provider settings changed. Reload and try again.']);
                }
                $definition = $registry->definition($key);
                $model = $newModel ?? $provider?->model_identifier;
                $options = $provider?->settings_json ?? [];
                if ($secret === null && $key !== 'local' && empty($provider?->encrypted_credentials['api_key'])) {
                    throw ValidationException::withMessages(['api_key.'.$key => 'Enter an API key for this provider.']);
                }
                $saved[] = $configuration->save($provider, [
                    'provider_key' => $key, 'display_name' => $provider?->display_name ?? $definition['name'],
                    'endpoint' => $definition['endpoint'], 'auth_method' => 'api_key', 'api_key' => $secret,
                    'model_identifier' => $model, 'is_active' => $model !== null, 'version' => $version,
                    'daily_quota_limit' => $provider?->daily_quota_limit ?? 10, 'timeout_seconds' => $provider?->timeout_seconds ?? 30,
                    'structured_output' => $options['structured_output'] ?? false, 'max_output_tokens' => $options['max_output_tokens'] ?? 2000,
                    'daily_token_limit' => $options['daily_token_limit'] ?? 100000, 'max_concurrent' => $options['max_concurrent'] ?? 1,
                    'editorial_instructions' => $options['editorial_instructions'] ?? '', 'model_documentation_url' => $options['model_documentation_url'] ?? '',
                ], $request->user());
            }

            return $saved;
        });
        if ($saved === []) {
            throw ValidationException::withMessages(['connection' => 'Enter an API key or model to save a connection.']);
        }

        $requested = 0;
        $blocked = 0;
        if (app(AiTransport::class)->allowed()) {
            foreach ($saved as $provider) {
                if (! $provider->is_active) {
                    continue;
                }
                try {
                    $run = $engine->reserve($provider, ['request_token' => (string) Str::uuid()], $request->user(), 'connection');
                    if ($run->status === 'queued') {
                        GenerateAiRun::dispatch($run->id);
                    }
                    $requested++;
                } catch (AiOperationException) {
                    $blocked++;
                }
            }
        }
        $message = $requested
            ? 'Configuration saved. Model verification requested for '.$requested.' provider(s).'
            : 'Configuration saved. Open a provider to select and test its model.';
        if ($blocked) {
            $message .= ' Review the provider before retrying verification.';
        }

        return to_route('admin.ai.providers.index', ['tab' => $tab])->with('status', $message);
    }

    public function defaults(Request $request, ProviderConfiguration $service)
    {
        $tasks = array_keys(ProviderConfiguration::DEFAULT_TASKS);
        $data = $request->validate([
            'defaults' => ['required', 'array:'.implode(',', $tasks)],
            'defaults.*' => ['nullable', 'integer', 'exists:ai_providers,id'],
        ]);
        $service->saveDefaults($data['defaults'], $request->user());

        return to_route('admin.ai.providers.index')->with('status', 'Editor defaults saved.');
    }

    public function create(Request $request, ProviderRegistry $registry)
    {
        $options = $request->validate([
            'provider' => ['sometimes', Rule::in(array_keys($registry->configuredDefinitions()))],
            'auth' => ['sometimes', Rule::in([ClaudeOAuth::METHOD])],
        ]);
        $selection = $options['provider'] ?? 'openai';
        $definition = $registry->definition($selection);
        $auth = $selection === 'anthropic' ? ($options['auth'] ?? 'api_key') : 'api_key';

        return $this->form(new AiProvider([
            'provider_key' => $selection, 'display_name' => $definition['name'],
            'settings_json' => ['endpoint' => $definition['endpoint'], 'auth_method' => $auth],
        ]));
    }

    public function edit(AiProvider $provider)
    {
        return $this->form($provider);
    }

    private function form(AiProvider $provider)
    {
        $usage = $provider->exists ? $provider->runs()->where('created_at', '>=', now()->utc()->startOfDay())
            ->selectRaw('COUNT(*) as attempts, COALESCE(SUM(reserved_tokens), 0) as reserved')->first() : null;

        $definitions = app(ProviderRegistry::class)->configuredDefinitions();
        if ($provider->exists && ! isset($definitions[$provider->provider_key])) {
            $definitions[$provider->provider_key] = app(ProviderRegistry::class)->definition($provider->provider_key);
            $definitions[$provider->provider_key]['endpoint'] = $provider->settings_json['endpoint'] ?? '';
        }

        return view('admin.ai.provider-edit', ['provider' => $provider, 'definitions' => $definitions, 'usage' => $usage]);
    }

    public function store(SaveProviderRequest $request, ProviderConfiguration $service)
    {
        $provider = $service->save(null, $request->validated(), $request->user());

        return to_route('admin.ai.providers.edit', $provider)->with('status', 'Provider configuration saved. No external request was sent.');
    }

    public function update(SaveProviderRequest $request, AiProvider $provider, ProviderConfiguration $service)
    {
        $service->save($provider, $request->validated(), $request->user());

        return to_route('admin.ai.providers.edit', $provider)->with('status', 'Configuration saved. Connection verification must be renewed.');
    }

    public function action(Request $request, AiProvider $provider, string $action, AiEngine $engine)
    {
        $data = $request->validate(['confirm' => ['required', Rule::in(['yes'])], 'request_token' => ['required', 'uuid'], 'version' => ['required', 'integer', 'min:1']]);
        abort_if($provider->lock_version !== (int) $data['version'], 409, 'Provider changed. Reload.');
        if ($action === 'disconnect') {
            $revoked = app(ProviderConfiguration::class)->disconnect($provider, (int) $data['version'], $request->user());
            $message = $revoked ? 'Claude organization unlinked and the local credential removed.' : 'Provider disconnected. The local credential was removed.';
            if (! $revoked && app(ClaudeOAuth::class)->usesOAuth($provider)) {
                $message .= ' Manage any remaining approval in Claude Console.';
            }

            return to_route('admin.ai.providers.edit', $provider)->with('status', $message);
        }
        if ($action === 'default') {
            if (! app(ProviderConfiguration::class)->ready($provider)) {
                throw new AiOperationException('MODEL CAPABILITY NOT VERIFIED');
            }
            app(SiteConfigurationService::class)->upsertSetting('ai.default_provider_id', $provider->id, ['group' => 'ai', 'value_type' => 'integer', 'is_public' => false], $request->user()->id);

            return to_route('admin.ai.providers.index')->with('status', 'Default text provider saved.');
        }
        if ($action === 'connect') {
            app(AiTransport::class)->enabled();
            app(ProviderConfiguration::class)->invalidateWorkloadToken($provider);
        }
        $run = $engine->reserve($provider, $data, $request->user(), $action === 'models' ? 'models' : 'connection');
        if ($run->status === 'queued') {
            GenerateAiRun::dispatch($run->id);
        }

        return to_route('admin.ai.runs.show', $run);
    }

    public function generateForm()
    {
        return view('admin.ai.generate', ['providers' => AiProvider::where('is_active', true)->orderBy('provider_key')->get(), 'categories' => Category::where('is_active', true)->orderBy('default_name')->get(['id', 'default_name']), 'locales' => CmsContent::locales(), 'token' => (string) Str::uuid(), 'defaultId' => app(SiteConfigurationService::class)->getOperationalSetting('ai.default_provider_id')]);
    }

    public function generate(GenerateDraftRequest $request, AiEngine $engine)
    {
        $data = $request->validated();
        $data['category_id'] = (int) $data['category_id'];
        $data['sources'] = array_map(fn ($source, $index) => array_replace($source, ['reference' => 'S'.($index + 1), 'retrieved_at' => CmsContent::utcDate($source['retrieved_at'])]), array_values($data['sources'] ?? []), array_keys(array_values($data['sources'] ?? [])));
        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > 32000) {
            throw new AiOperationException('INPUT TOO LARGE');
        }
        $run = $engine->reserve(AiProvider::findOrFail($data['provider_id']), $data, $request->user());
        if ($run->status === 'queued') {
            GenerateAiRun::dispatch($run->id);
        }

        return to_route('admin.ai.runs.show', $run);
    }

    public function history(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(['queued', 'processing', 'completed', 'failed', 'cancelled'])], 'page' => ['nullable', 'integer', 'between:1,10000']]);

        return view('admin.ai.history', ['runs' => AiRun::with('provider:id,display_name')->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))->orderByDesc('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function show(Request $request, AiRun $run, AiEngine $engine)
    {
        $engine->authorizeEditorRun($run, $request->user());

        return view('admin.ai.run', ['run' => $run->load('provider:id,display_name')]);
    }

    public function saveDraft(Request $request, AiRun $run, AiEngine $engine)
    {
        $request->validate(['confirm' => ['required', Rule::in(['yes'])]]);
        $article = $engine->saveDraft($run, $request->user());

        return to_route('admin.articles.edit', $article)->with('status', 'AI-assisted unpublished draft saved. Sources and claims remain unverified.');
    }

    public function cancel(Request $request, AiRun $run, AiEngine $engine)
    {
        $engine->authorizeEditorRun($run, $request->user());
        $request->validate(['confirm' => ['required', Rule::in(['yes'])]]);
        DB::transaction(function () use ($run): void {
            $locked = AiRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'queued') {
                throw new AiOperationException('ONLY QUEUED REQUESTS CAN BE CANCELLED');
            }
            $locked->update(['status' => 'cancelled', 'finished_at' => now()]);
        });

        return to_route('admin.ai.runs.show', $run)->with('status', 'Pending operation cancelled. The daily reservation is retained.');
    }
}
