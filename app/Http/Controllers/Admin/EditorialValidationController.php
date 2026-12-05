<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainConflictException;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\EditorialCheck;
use App\Services\Ai\AiEngine;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\EditorialContentQuality;
use App\Services\EditorialValidationService;
use App\Support\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EditorialValidationController extends Controller
{
    public function show(Article $article, EditorialContentQuality $quality)
    {
        Gate::authorize('update', $article);
        Gate::authorize('articles.verify');

        $copy = app(ArticleCmsService::class)->workingCopy($article);

        return view('admin.cms.articles.validation', [
            'article' => $article,
            'copy' => $copy,
            'qualityWarnings' => $quality->warnings($copy),
            'check' => EditorialCheck::where('article_revision_id', $article->current_revision_id)->first(),
            'providers' => AiProvider::where('is_active', true)->get(),
            'factDefault' => app(ProviderConfiguration::class)->defaults()['article_check'] ?? null,
            'token' => Str::uuid(),
        ]);
    }

    public function action(Request $request, Article $article, string $action)
    {
        Gate::authorize('update', $article);
        Gate::authorize('articles.verify');
        $plain = fn ($max) => CmsContent::plainRules($max, true);
        $rules = ['revision_id' => ['required', 'integer'], 'confirm' => ['required', Rule::in(['yes'])]];
        if ($action !== 'analyze') {
            $rules += ['version' => ['required', 'integer', 'min:1']];
        }
        if (in_array($action, ['assess', 'risk'], true)) {
            $rules['notes'] = $plain(2000);
        }
        if ($action === 'assess') {
            $rules += ['claims' => ['required', 'array', 'max:160'], 'claims.*' => ['array:decision,source_reference,quote,notes,advisory_disagreement_resolved'], 'claims.*.decision' => ['required', Rule::in(['supported', 'contradicted', 'unresolved'])], 'claims.*.source_reference' => ['nullable', 'regex:/^S[1-9][0-9]?$/D'], 'claims.*.quote' => ['nullable', 'string', 'max:1500'], 'claims.*.notes' => $plain(1000), 'claims.*.advisory_disagreement_resolved' => ['nullable', Rule::in(['yes'])], 'duplicates' => ['sometimes', 'array', 'max:20'], 'duplicates.*' => ['array:decision,notes'], 'duplicates.*.decision' => ['required', Rule::in(['distinct_or_follow_up', 'unresolved'])], 'duplicates.*.notes' => $plain(1000)];
        }
        if ($action === 'advisory') {
            $rules += ['provider_id' => ['required', 'integer', 'exists:ai_providers,id'], 'request_token' => ['required', 'uuid']];
            Gate::authorize('ai.manage');
        }
        $data = $request->validate($rules);
        CmsContent::checkVersion($article, $data['revision_id']);
        $service = app(EditorialValidationService::class);
        if ($action === 'analyze') {
            $service->record($article, $request->user());
        } elseif ($action === 'assess') {
            $service->assess($article, (int) $data['version'], $data['claims'], $data['duplicates'] ?? [], $data['notes'], $request->user());
        } elseif ($action === 'risk') {
            $service->riskEndorsement($article, (int) $data['version'], $data['notes'], $request->user());
        } else {
            $check = $service->record($article, $request->user());
            if ($check->lock_version !== (int) $data['version']) {
                throw new DomainConflictException('Validation changed. Reload before requesting advisory review.');
            }
            $run = app(AiEngine::class)->reserve(AiProvider::findOrFail($data['provider_id']), ['request_token' => $data['request_token'], 'locale' => array_key_first(app(ArticleCmsService::class)->workingCopy($article)['translations']), 'article_context' => $service->context($article)], $request->user(), 'article_check');
            GenerateAiRun::dispatch($run->id);

            return redirect()->route('admin.ai.runs.show', $run);
        }

        return back()->with('status', 'Exact revision validation updated. Publication requires all editorial gates.');
    }
}
