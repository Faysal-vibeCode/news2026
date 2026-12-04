<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AutomationConfigurationRequest;
use App\Jobs\AdvanceAutomationRun;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\Locale;
use App\Models\ResearchSource;
use App\Models\RetentionCase;
use App\Services\Automation\AutomationConfiguration;
use App\Services\Automation\AutomationService;
use App\Services\Automation\RetentionService;
use App\Support\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AutomationController extends Controller
{
    public function settings()
    {
        return view('admin.automation.settings', ['settings' => app(AutomationConfiguration::class)->current(), 'categories' => Category::where('is_active', true)->get(), 'locales' => Locale::where('is_active', true)->get(), 'sources' => ResearchSource::where('is_active', true)->get(), 'providers' => AiProvider::where('is_active', true)->get(), 'token' => Str::uuid()]);
    }

    public function save(AutomationConfigurationRequest $request)
    {
        app(AutomationConfiguration::class)->save($request->validated(), $request->user());

        return back()->with('status', 'Automation configuration saved. Existing live and publication gates are unchanged.');
    }

    public function stop(Request $request)
    {
        $data = $request->validate(['version' => ['required', 'integer'], 'confirm' => ['required', Rule::in(['yes'])]]);
        app(AutomationConfiguration::class)->stop((int) $data['version'], $request->user());

        return back()->with('status', 'Automation master OFF. New stages stopped; already in-flight requests may complete.');
    }

    public function start(Request $request)
    {
        $data = $request->validate(['request_token' => ['required', 'uuid'], 'category_id' => ['required', 'integer'], 'locale' => ['required', CmsContent::localeRule()], 'confirm' => ['required', Rule::in(['yes'])]]);
        $run = app(AutomationService::class)->startDraft($request->user(), $data['request_token'], (int) $data['category_id'], $data['locale']);
        if ($run->wasRecentlyCreated) {
            AdvanceAutomationRun::dispatch($run->id);
        }

        return to_route('admin.automation.show', $run);
    }

    public function tick(Request $request)
    {
        $request->validate(['confirm' => ['required', Rule::in(['yes'])]]);
        $result = app(AutomationService::class)->tick();

        return back()->with('status', 'Scheduler scan: '.$result['master'].'; reserved '.$result['reserved'].'; safe-stage jobs '.$result['advanced'].'.');
    }

    public function index(Request $request)
    {
        $state = $request->string('state')->toString();
        $states = array_merge(AutomationService::RUNNABLE, AutomationService::TERMINAL, ['paused', 'waiting_review', 'waiting_adjudication', 'waiting_activation', 'blocked_dependencies', 'needs_reconciliation']);

        return view('admin.automation.index', ['runs' => AutomationRun::when(in_array($state, $states, true), fn ($q) => $q->where('state', $state))->latest('id')->paginate(20)->withQueryString(), 'states' => $states, 'state' => $state]);
    }

    public function show(AutomationRun $automation)
    {
        return view('admin.automation.show', ['run' => $automation, 'settings' => app(AutomationConfiguration::class)->current()]);
    }

    public function action(Request $request, AutomationRun $automation, string $action)
    {
        $data = $request->validate(['version' => ['required', 'integer'], 'confirm' => ['required', Rule::in(['yes'])]]);
        app(AutomationService::class)->control($automation, $action, (int) $data['version'], $request->user());

        return back()->with('status', 'Automation action recorded. Review the actual state below.');
    }

    public function retention(Request $request)
    {
        $anchor = $request->query('anchor', 'undecided');
        abort_unless(is_string($anchor) && in_array($anchor, RetentionService::ANCHORS, true), 422);

        return view('admin.automation.retention', ['preview' => app(RetentionService::class)->preview($anchor), 'anchor' => $anchor, 'cases' => RetentionCase::latest('id')->limit(100)->get(), 'articles' => Article::where('is_ai_assisted', true)->whereHas('aiRuns', fn ($q) => $q->where('task', 'draft')->where('status', 'completed'))->with('currentRevision')->latest('id')->limit(50)->get()]);
    }

    public function classify(Request $request)
    {
        $data = $request->validate(['article_id' => ['required', 'integer', 'exists:articles,id'], 'revision_id' => ['required', 'integer'], 'notes' => CmsContent::plainRules(2000, true), 'confirm' => ['required', Rule::in(['yes'])]]);
        app(RetentionService::class)->classify(Article::findOrFail($data['article_id']), (int) $data['revision_id'], $data['notes'], $request->user());

        return back()->with('status', 'Exact revision classified by human assessment. No expiry policy or deletion was authorized.');
    }

    public function hold(Request $request, RetentionCase $case)
    {
        $data = $request->validate(['version' => ['required', 'integer'], 'notes' => CmsContent::plainRules(2000, true), 'confirm' => ['required', Rule::in(['yes'])]]);
        app(RetentionService::class)->requestDeletion($case, (int) $data['version'], $data['notes'], $request->user());

        return back()->with('status', 'Deletion review recorded as POLICY HOLD. Article, evidence, publication events and media were preserved.');
    }
}
