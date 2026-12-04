<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOperationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Research\ClaimRequest;
use App\Http\Requests\Admin\Research\RunRequest;
use App\Http\Requests\Admin\Research\SourceRequest;
use App\Jobs\DiscoverResearch;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Category;
use App\Models\Locale;
use App\Models\ResearchClaim;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Services\Ai\AiEngine;
use App\Services\Research\ResearchReview;
use App\Services\Research\ResearchService;
use App\Services\Research\SourceTransport;
use App\Support\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResearchController extends Controller
{
    public function sources()
    {
        return view('admin.research.sources', ['sources' => ResearchSource::orderBy('name')->paginate(20)]);
    }

    public function sourceForm(?ResearchSource $source = null)
    {
        return view('admin.research.source-form', ['source' => $source ?? new ResearchSource]);
    }

    public function sourceSave(SourceRequest $request, ?ResearchSource $source = null)
    {
        app(ResearchService::class)->saveSource($source, $request->validated(), $request->user());

        return redirect()->route('admin.research.sources')->with('status', 'Source approval saved. No retrieval was performed.');
    }

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();

        return view('admin.research.index', ['runs' => ResearchRequest::when(in_array($status, ['queued', 'processing', 'completed', 'failed', 'cancelled'], true), fn ($q) => $q->where('status', $status))->latest('id')->paginate(20)->withQueryString(), 'status' => $status]);
    }

    public function create()
    {
        return view('admin.research.create', ['sources' => ResearchSource::where('is_active', true)->orderBy('name')->get(), 'locales' => Locale::where('is_active', true)->get(), 'token' => Str::uuid(), 'enabled' => config('research.retrieval_enabled') || app(SourceTransport::class)->testOnly(), 'simulated' => app(SourceTransport::class)->testOnly()]);
    }

    public function store(RunRequest $request)
    {
        $run = app(ResearchService::class)->reserve($request->validated(), $request->user());
        if ($run->wasRecentlyCreated) {
            DiscoverResearch::dispatch($run->id);
        }

        return redirect()->route('admin.research.show', $run)->with('status', 'Research request recorded. Review actual status and evidence below.');
    }

    public function show(ResearchRequest $research)
    {
        return view('admin.research.show', ['research' => $research->load(['evidence', 'claims.evidence']), 'decision' => app(ResearchService::class)->decision($research), 'providers' => AiProvider::where('is_active', true)->get(), 'categories' => Category::where('is_active', true)->get(), 'reviews' => AiRun::where('research_request_id', $research->id)->latest('id')->get(), 'token' => Str::uuid()]);
    }

    public function claim(ClaimRequest $request, ResearchRequest $research)
    {
        $data = $request->validated();
        $data['version'] = (int) $data['version'];
        app(ResearchService::class)->addClaim($research, $data, $request->user());

        return back()->with('status', 'Human claim assessment recorded. It is not automatic factual verification.');
    }

    public function cancel(Request $request, ResearchRequest $research)
    {
        $data = $request->validate(['version' => ['required', 'integer'], 'confirm' => ['required', Rule::in(['yes'])]]);
        app(ResearchService::class)->cancel($research, (int) $data['version'], $request->user());

        return back()->with('status', 'Queued research cancelled. Reservation retained.');
    }

    public function retire(Request $request, ResearchRequest $research, ResearchClaim $claim)
    {
        $data = $request->validate(['version' => ['required', 'integer'], 'notes' => CmsContent::plainRules(2000, true), 'confirm' => ['required', Rule::in(['yes'])]]);
        app(ResearchService::class)->retireClaim($research, $claim, (int) $data['version'], $data['notes'], $request->user());

        return back()->with('status', 'Claim retired with audit reason. Evidence and previous assessment retained.');
    }

    public function draft(Request $request, ResearchRequest $research)
    {
        $data = $request->validate(['provider_id' => ['required', 'integer', 'exists:ai_providers,id'], 'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)], 'request_token' => ['required', 'uuid'], 'confirm' => ['required', Rule::in(['yes'])]]);
        $input = app(ResearchService::class)->draftInput($research, $data, $request->user());
        $run = app(AiEngine::class)->reserve(AiProvider::findOrFail($data['provider_id']), $input, $request->user());
        GenerateAiRun::dispatch($run->id);

        return redirect()->route('admin.ai.runs.show', $run);
    }

    public function review(Request $request, ResearchRequest $research)
    {
        $data = $request->validate(['provider_id' => ['required', 'integer', 'exists:ai_providers,id'], 'role' => ['required', Rule::in(['primary', 'secondary'])], 'request_token' => ['required', 'uuid'], 'confirm' => ['required', Rule::in(['yes'])]]);
        if ($research->status !== 'completed' || $research->claims()->where('is_active', true)->doesntExist()) {
            throw new AiOperationException('NO CLAIMS TO REVIEW');
        }
        if ($data['role'] === 'secondary') {
            $primary = AiRun::where('research_request_id', $research->id)->where('task', 'research_primary')->latest('id')->first();
            if (! $primary || $primary->status !== 'completed' || $primary->provider->provider_key === AiProvider::findOrFail($data['provider_id'])->provider_key) {
                throw new AiOperationException('SECONDARY REVIEW REQUIRES A DIFFERENT APPROVED PROVIDER');
            }
        }
        $context = app(ResearchReview::class)->context($research);
        $run = app(AiEngine::class)->reserve(AiProvider::findOrFail($data['provider_id']), ['request_token' => $data['request_token'], 'locale' => $research->locale, 'research_context' => $context], $request->user(), 'research_'.$data['role']);
        GenerateAiRun::dispatch($run->id);

        return back()->with('status', 'Advisory AI review requested. A model opinion cannot verify facts.');
    }
}
