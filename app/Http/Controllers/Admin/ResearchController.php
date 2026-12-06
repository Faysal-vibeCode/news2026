<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Research\ClaimRequest;
use App\Http\Requests\Admin\Research\RunRequest;
use App\Http\Requests\Admin\Research\SourceRequest;
use App\Jobs\DiscoverResearch;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\Category;
use App\Models\Locale;
use App\Models\ResearchClaim;
use App\Models\ResearchEvidence;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Services\Ai\AiEngine;
use App\Services\Research\ClaimExtraction;
use App\Services\Research\DiscoveryRegistry;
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
        $sources = ResearchSource::orderBy('name')->paginate(20);
        $retrievals = ResearchEvidence::query()
            ->whereIn('research_source_id', $sources->getCollection()->modelKeys())
            ->selectRaw('research_source_id, MAX(retrieved_at) AS latest_item')
            ->groupBy('research_source_id')->pluck('latest_item', 'research_source_id');

        return view('admin.research.sources', [
            'sources' => $sources,
            'retrievals' => $retrievals,
            'availability' => app(DiscoveryRegistry::class)->availability(),
        ]);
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

    public function schedule(Request $request)
    {
        $timezone = 'Asia/Dhaka';
        $news = Article::query()->where('articles.content_type', ArticleContentType::News)
            ->join('article_revisions as working_revision', 'working_revision.id', '=', 'articles.current_revision_id')
            ->select('articles.*')->with('currentRevision:id,snapshot_json');

        return view('admin.research.schedule', [
            'timezone' => $timezone,
            'tomorrow' => now($timezone)->addDay()->setTime(9, 0),
            'scheduled' => (clone $news)->where('working_revision.snapshot_json->status', ArticleStatus::Scheduled->value)
                ->whereNotNull('working_revision.snapshot_json->scheduled_at')
                ->orderBy('working_revision.snapshot_json->scheduled_at')->orderBy('articles.id')->paginate(15, ['*'], 'scheduled'),
            'approved' => $request->user()->can('articles.publish')
                ? $news->where('working_revision.snapshot_json->status', ArticleStatus::Approved->value)->latest('articles.id')
                    ->paginate(10, ['*'], 'approved')
                : collect(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.research.create', ['sources' => ResearchSource::where('is_active', true)->orderBy('name')->get(), 'locales' => Locale::where('is_active', true)->get(), 'token' => Str::uuid(), 'enabled' => config('research.retrieval_enabled') || app(SourceTransport::class)->testOnly(), 'simulated' => app(SourceTransport::class)->testOnly(), 'plannedFor' => $request->query('plan') === 'tomorrow' ? now('Asia/Dhaka')->addDay()->toDateString() : null]);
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

    public function corrective(Request $request, ResearchRequest $research, string $operation)
    {
        $rules = ['version' => ['required', 'integer'], 'confirm' => ['required', Rule::in(['yes'])]];
        if (in_array($operation, ['additional', 'adjudicate'], true)) {
            $rules['notes'] = CmsContent::plainRules(2000, true);
        }
        if ($operation === 'extract') {
            $rules += ['provider_id' => ['required', 'integer', 'exists:ai_providers,id'], 'request_token' => ['required', 'uuid']];
        }
        if ($operation === 'context') {
            $rules += ['risk_tags' => ['sometimes', 'array', 'max:5'], 'risk_tags.*' => [Rule::in(['medical', 'financial', 'allegation', 'public_safety', 'developing'])], 'event_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'development_notes' => CmsContent::plainRules(2000, true)];
        }
        if ($operation === 'adjudicate') {
            $rules += ['assessments' => ['required', 'array', 'max:30'], 'assessments.*' => ['array:decision,evidence_id,quote,notes,dates_checked,numbers_checked'], 'assessments.*.decision' => ['required', Rule::in(['supported', 'contradicted', 'unresolved'])], 'assessments.*.evidence_id' => ['nullable', 'integer'], 'assessments.*.quote' => ['nullable', 'string', 'max:1500'], 'assessments.*.notes' => CmsContent::plainRules(1000, true), 'assessments.*.dates_checked' => ['nullable', Rule::in(['yes'])], 'assessments.*.numbers_checked' => ['nullable', Rule::in(['yes'])]];
        }
        $data = $request->validate($rules);
        if ($research->lock_version !== (int) $data['version']) {
            throw new DomainConflictException('Research changed. Reload first.');
        }
        $service = app(ResearchService::class);
        if ($operation === 'extract') {
            $context = app(ClaimExtraction::class)->context($research);
            $run = app(AiEngine::class)->reserve(AiProvider::findOrFail($data['provider_id']), ['request_token' => $data['request_token'], 'locale' => $research->locale, 'extraction_context' => $context], $request->user(), 'research_extract');
            GenerateAiRun::dispatch($run->id);

            return redirect()->route('admin.ai.runs.show', $run);
        }
        if ($operation === 'additional') {
            $child = $service->additionalResearch($research, (int) $data['version'], $data['notes'], $request->user());
            DiscoverResearch::dispatch($child->id);
        } elseif ($operation === 'attach') {
            $service->attachAdditional($research, (int) $data['version'], $request->user());
        } elseif ($operation === 'context') {
            $service->editorialContext($research, (int) $data['version'], $data + ['risk_tags' => []], $request->user());
        } else {
            app(ResearchReview::class)->adjudicate($research, (int) $data['version'], $data['assessments'], $data['notes'], $request->user());
        }

        return back()->with('status', 'Research assessment recorded. Changed evidence invalidates prior advisory review; uncertainty remains protected.');
    }
}
