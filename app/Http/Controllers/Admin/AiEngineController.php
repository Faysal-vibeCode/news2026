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
use App\Services\Ai\ProviderConfiguration;
use App\Services\SiteConfigurationService;
use App\Support\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AiEngineController extends Controller
{
    public function index()
    {
        return view('admin.ai.providers', ['providers' => AiProvider::orderBy('provider_key')->get(), 'definitions' => config('ai.providers'), 'defaultId' => app(SiteConfigurationService::class)->getOperationalSetting('ai.default_provider_id'), 'testOnly' => app(AiTransport::class)->testOnly(), 'defaults' => app(ProviderConfiguration::class)->defaults()]);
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

    public function create()
    {
        return $this->form(new AiProvider);
    }

    public function edit(AiProvider $provider)
    {
        return $this->form($provider);
    }

    private function form(AiProvider $provider)
    {
        $usage = $provider->exists ? $provider->runs()->where('created_at', '>=', now()->utc()->startOfDay())
            ->selectRaw('COUNT(*) as attempts, COALESCE(SUM(reserved_tokens), 0) as reserved')->first() : null;

        return view('admin.ai.provider-edit', ['provider' => $provider, 'definitions' => config('ai.providers'), 'usage' => $usage]);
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
            app(ProviderConfiguration::class)->disconnect($provider, (int) $data['version'], $request->user());

            return to_route('admin.ai.providers.edit', $provider)->with('status', 'Provider disconnected. The locally stored key was removed.');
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
