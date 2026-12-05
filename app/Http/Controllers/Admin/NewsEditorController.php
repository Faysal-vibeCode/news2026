<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiOperationException;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\EditorialCheck;
use App\Models\Media;
use App\Models\ResearchRequest;
use App\Services\Ai\AiEngine;
use App\Services\Ai\EditorImage;
use App\Services\Ai\EditorProposal;
use App\Services\Ai\GeneratedFactValidator;
use App\Services\ArticleCmsService;
use App\Services\EditorialValidationService;
use App\Services\Research\DuplicateDetector;
use App\Services\Research\EditorEvidence;
use App\Services\Research\ResearchService;
use App\Support\CmsContent;
use App\Support\ContentFingerprint;
use App\Support\PublicSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NewsEditorController extends Controller
{
    public const OPERATIONS = ['draft', 'rewrite', 'translate', 'seo_optimize', 'image', 'auto_meta', 'fact_check', 'duplicates'];

    public function operate(Request $request, string $operation, AiEngine $engine, EditorProposal $editor): JsonResponse
    {
        $local = in_array($operation, ['auto_meta', 'fact_check', 'duplicates'], true);
        if (! $local) {
            Gate::authorize('ai.manage');
        }
        if ($operation === 'fact_check') {
            Gate::authorize('articles.verify');
        }
        if ($operation === 'image') {
            Gate::authorize('media.manage');
        }
        $data = $request->validate([
            'article_id' => ['nullable', 'integer'],
            'revision_id' => ['required', 'integer', 'min:0'],
            'locale' => ['required', 'string', CmsContent::localeRule()],
        ]);
        $article = $this->article($data);

        if ($operation === 'image') {
            $input = $request->validate([
                'image_model' => ['required', Rule::in([config('ai.image_model')])],
                'ratio' => ['required', Rule::in(array_keys(EditorImage::SIZES))],
                'image_prompt' => CmsContent::plainRules(2000, true),
                'alt_text' => CmsContent::plainRules(300, true),
                'caption' => CmsContent::plainRules(500, true),
            ]);
        } elseif ($operation === 'draft') {
            abort_if($article !== null, 422, 'Generate News starts a separate unpublished draft. Use Rewrite for this article.');
            $input = $this->draftInput($request, $data);
        } else {
            $copy = $request->validate([
                'headline' => CmsContent::plainRules(255, $operation !== 'rewrite'),
                'summary' => CmsContent::plainRules(3000),
                'body' => ['nullable', 'string', 'max:'.($local ? 200000 : 30000)],
                'event_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            ]);
            $fields = ['headline' => '', 'summary' => '', 'body' => ''];
            $fields = array_replace($fields, array_filter(Arr::only($copy, array_keys($fields)), 'is_string'));
            if ($local) {
                return response()->json($this->inspect($request, $operation, $data['locale'], $fields, $copy['event_date'] ?? null, $article, $editor));
            }
            $instructions = $request->validate([
                'instruction' => CmsContent::plainRules(2000),
                'scope' => [$operation === 'rewrite' ? 'required' : 'nullable', 'nullable', Rule::in(['headline', 'selection', 'article'])],
                'selection' => CmsContent::plainRules(8000),
                'target_locale' => ['nullable', 'string', CmsContent::localeRule(), 'different:locale'],
            ]);
            $scope = $operation === 'rewrite' ? ($instructions['scope'] ?? 'article') : 'article';
            if ($operation === 'translate' && (! $article || empty($instructions['target_locale']))) {
                throw ValidationException::withMessages(['target_locale' => 'Save the source draft and choose a different enabled target language.']);
            }
            $requiredText = $scope === 'headline' || $operation === 'seo_optimize' ? $fields['headline'] : $editor->plainBody($fields['body']);
            if (! CmsContent::hasText($requiredText) || ($scope === 'selection' && empty($instructions['selection']))) {
                throw ValidationException::withMessages(['body' => 'Enter article text or select plain text in the article body.']);
            }

            $fields['body'] = $editor->plainBody($fields['body']);
            if ($scope === 'selection' && ! str_contains($fields['body'], $instructions['selection'])) {
                throw ValidationException::withMessages(['selection' => 'The selection must be plain text from the body.']);
            }
            $input = ['editor_context' => [
                'scope' => $scope,
                'locale' => $data['locale'],
                'target_locale' => $operation === 'translate' ? $instructions['target_locale'] : null,
                'instruction' => $instructions['instruction'] ?? '',
                'selection' => $scope === 'selection' ? $instructions['selection'] : null,
                'original' => match ($scope) {
                    'headline' => Arr::only($fields, ['headline']),
                    'selection' => [],
                    default => $fields,
                },
            ]];
        }

        $providerInput = $request->validate([
            'confirm' => ['required', Rule::in(['yes'])],
            'request_token' => ['required', 'uuid'],
            'provider_id' => ['required', 'integer', 'exists:ai_providers,id'],
            'model' => [$operation === 'image' ? 'nullable' : 'required', 'string', 'max:120'],
        ]);
        $provider = AiProvider::findOrFail($providerInput['provider_id']);
        if ($operation === 'image' ? ! app(EditorImage::class)->available($provider, $input['image_model']) : ($providerInput['model'] ?? null) !== $provider->model_identifier) {
            throw ValidationException::withMessages(['model' => 'Choose the configured model for this provider and operation.']);
        }
        $input += array_intersect_key($data, ['locale' => true]) + [
            'request_token' => $providerInput['request_token'],
            'selected_model' => $providerInput['model'] ?? null,
            'editor_binding' => ['article_id' => $article?->id, 'revision_id' => (int) $data['revision_id']],
        ];
        $input['editor_request_hash'] = ContentFingerprint::hash($input);
        if (strlen(json_encode($input, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) > 64000) {
            throw ValidationException::withMessages(['body' => 'The combined AI input exceeds 64 KB. Reduce the selection or evidence.']);
        }
        $run = $engine->reserve($provider, $input, $request->user(), $operation);
        if ($run->status === 'queued') {
            GenerateAiRun::dispatch($run->id);
        }

        return $this->status($request, $run->refresh());
    }

    public function resources(EditorEvidence $evidence): JsonResponse
    {
        Gate::authorize('create', Article::class);

        return response()->json(['research' => $evidence->reviewed()])->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, AiRun $run): JsonResponse
    {
        $this->authorizeRun($request, $run);
        $payload = $run->request_payload;
        $result = $run->result_json;
        $target = $payload['editor_context']['target_locale'] ?? null;
        $existingTranslation = null;
        if ($target && $run->status === 'completed') {
            $article = Article::findOrFail($payload['editor_binding']['article_id']);
            $translation = app(ArticleCmsService::class)->workingCopy($article)['translations'][$target] ?? null;
            $existingTranslation = $translation === null ? null : Arr::only($translation, [
                'headline', 'summary', 'body', 'slug', 'seo_title', 'seo_description', 'canonical_url',
                'focus_keyword', 'og_title', 'og_description', 'og_image_media_id', 'robots_index',
            ]);
        }
        if ($run->task === 'image' && isset($result['media_id'])) {
            Gate::authorize('media.manage');
            $media = Media::where('processing_status', 'ready')->find($result['media_id']);
            if ($media) {
                $result += ['preview_url' => route('admin.media.preview', $media), 'media_url' => route('admin.media.edit', $media), 'alt_text' => $media->alt_text, 'caption' => $media->caption];
            }
        }

        return response()->json([
            'status' => $run->status,
            'task' => $run->task,
            'run_id' => $run->id,
            'status_url' => route('admin.news-editor.runs.show', $run),
            'cancel_url' => route('admin.news-editor.runs.cancel', $run),
            'save_url' => $run->task === 'draft' ? route('admin.news-editor.runs.save', $run) : null,
            'target_locale' => $target,
            'existing_translation' => $existingTranslation,
            'error' => $run->error_category,
            'result' => $result,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, AiRun $run, AiEngine $engine): JsonResponse
    {
        $this->authorizeRun($request, $run);
        $article = $engine->saveDraft($run, $request->user());

        return response()->json(['editor_url' => route('admin.news-editor.edit', ['article' => $article, 'locale' => $run->locale])]);
    }

    public function cancel(Request $request, AiRun $run): JsonResponse
    {
        $this->authorizeRun($request, $run);
        DB::transaction(function () use ($run): void {
            $locked = AiRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'queued', 409, 'Only queued runs can be cancelled.');
            $locked->update(['status' => 'cancelled', 'finished_at' => now()]);
        });

        return $this->status($request, $run->refresh());
    }

    private function authorizeRun(Request $request, AiRun $run): void
    {
        Gate::authorize('ai.manage');
        abort_unless(isset($run->request_payload['editor_binding']), 404);
        app(AiEngine::class)->authorizeEditorRun($run, $request->user());
    }

    private function article(array $data): ?Article
    {
        $article = isset($data['article_id']) ? Article::findOrFail($data['article_id']) : null;
        Gate::authorize($article ? 'update' : 'create', $article ?? Article::class);
        if ($article) {
            CmsContent::checkVersion($article, $data['revision_id']);
        }

        return $article;
    }

    private function draftInput(Request $request, array $context): array
    {
        if (is_string($request->input('content_type'))) {
            $request->merge(['content_type' => strtolower($request->input('content_type'))]);
        }
        $data = $request->validate([
            'topic' => CmsContent::plainRules(500, true),
            'custom_prompt' => CmsContent::plainRules(2000),
            'content_type' => ['required', Rule::in(['news', 'blog'])],
            'length' => ['nullable', Rule::in(['brief', 'standard', 'extended'])],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'research_id' => ['nullable', 'integer', 'required_with:evidence_ids'],
            'evidence_ids' => ['nullable', 'array', 'max:8'],
            'evidence_ids.*' => ['integer', 'distinct'],
        ]);
        $sources = $this->sources($request, 8, 3000, true);
        if (isset($data['research_id'])) {
            $research = ResearchRequest::findOrFail($data['research_id']);
            $selected = array_map('intval', $data['evidence_ids'] ?? []);
            if (! $selected || $research->locale !== $context['locale']) {
                throw ValidationException::withMessages(['evidence_ids' => 'Select reviewed evidence in the article language.']);
            }
            $reviewed = app(ResearchService::class)->draftInput($research, $data + ['request_token' => 'workspace-selection'], $request->user());
            $selectedUrls = $research->evidence()->whereIn('id', $selected)->pluck('url')->all();
            $eligible = array_values(array_filter($reviewed['sources'], fn ($source) => in_array($source['url'], $selectedUrls, true)));
            if (count($eligible) !== count($selected)) {
                throw new AiOperationException('SELECT ONLY APPROVED RESEARCH EVIDENCE');
            }
            $sources = array_merge($sources, $eligible);
            $data['research_fingerprint'] = $reviewed['research_fingerprint'];
        }
        if (! $sources || count($sources) > 8 || count(array_unique(array_column($sources, 'url'))) !== count($sources)) {
            throw ValidationException::withMessages(['sources' => 'Provide one to eight distinct sources with reviewed excerpts.']);
        }
        $data['category_id'] = (int) $data['category_id'];
        $data['sources'] = array_map(fn ($source, $i) => array_replace($source, ['reference' => 'S'.($i + 1), 'retrieved_at' => CmsContent::utcDate($source['retrieved_at'])]), $sources, array_keys($sources));

        return Arr::except($data, ['evidence_ids']);
    }

    private function sources(Request $request, int $max, int $excerptMax, bool $forGeneration = false): array
    {
        $data = $request->validate([
            'sources' => ['nullable', 'array', 'max:'.$max],
            'sources.*.url' => ['required', 'string', 'max:1000', function ($field, $url, $fail): void {
                if (is_string($url) && PublicSource::url($url) === null) {
                    $fail('Use a public HTTPS source URL without credentials or tokens.');
                }
            }],
            'sources.*.publisher_name' => CmsContent::plainRules(190, $forGeneration),
            'sources.*.retrieved_at' => [$forGeneration ? 'required' : 'nullable', 'date', 'before_or_equal:now'],
            'sources.*.evidence_excerpt' => CmsContent::plainRules($excerptMax, $forGeneration),
        ]);

        return array_values(array_map(function ($source): array {
            $source = Arr::only($source, ['url', 'publisher_name', 'retrieved_at', 'evidence_excerpt']);
            $source['url'] = PublicSource::url($source['url']);

            return $source;
        }, $data['sources'] ?? []));
    }

    private function inspect(Request $request, string $operation, string $locale, array $fields, ?string $eventDate, ?Article $article, EditorProposal $editor): array
    {
        if (! CmsContent::hasText($fields['headline'])) {
            throw ValidationException::withMessages(['headline' => 'Enter a headline before running this check.']);
        }
        if ($operation === 'auto_meta') {
            return ['proposal' => $editor->automatic($fields)];
        }
        $sources = $this->sources($request, 20, 10000);
        $copy = ['article' => ['event_date' => $eventDate], 'translations' => [$locale => $fields], 'sources' => $sources];
        if ($operation === 'duplicates') {
            $existing = $article ? app(ArticleCmsService::class)->workingCopy($article) : [];
            $copy['translations'] += $existing['translations'] ?? [];
            $copy['editorial_context'] = $existing['editorial_context'] ?? [];
            $matches = app(DuplicateDetector::class)->inspect($copy, $article?->id);
            foreach ($matches as &$match) {
                $match['url'] = route('admin.news-editor.edit', ['article' => $match['article_id'], 'locale' => $match['locale']]);
            }

            return ['matches' => $matches];
        }

        return $this->factReport($copy, $locale, $article);
    }

    private function factReport(array $copy, string $locale, ?Article $article): array
    {
        $report = app(GeneratedFactValidator::class)->analyze($copy);
        $sources = $copy['sources'];
        $report['sources'] = array_map(fn ($source, $i) => $source + [
            'reference' => 'S'.($i + 1),
            'host' => parse_url($source['url'], PHP_URL_HOST),
            'stale' => isset($source['retrieved_at']) && Carbon::parse($source['retrieved_at'], 'UTC')->lt(now()->utc()->subDays(30)),
        ], $sources, array_keys($sources));
        if (! $article) {
            return $report;
        }
        $report['assessment_url'] = route('admin.articles.validation', $article);
        $saved = app(ArticleCmsService::class)->workingCopy($article);
        $original = $saved['translations'][$locale] ?? [];
        $fields = $copy['translations'][$locale];
        foreach ($fields as $key => $value) {
            if ($value !== ($original[$key] ?? '')) {
                return $report;
            }
        }
        $sourceIdentity = static fn (array $list) => array_map(fn ($source) => [$source['url'], $source['evidence_excerpt'] ?? null, CmsContent::utcDate($source['retrieved_at'] ?? null)], $list);
        if ($sourceIdentity($sources) !== $sourceIdentity($saved['sources'])) {
            return $report;
        }
        $check = EditorialCheck::where('article_revision_id', $article->current_revision_id)->first();
        if (! $check || ! hash_equals($check->content_hash, app(EditorialValidationService::class)->hash($saved))) {
            return $report;
        }
        foreach ($report['claims'] as &$claim) {
            $assessment = $check->assessments_json['claims'][$claim['key']] ?? null;
            if ($assessment !== null) {
                $claim['human_assessment'] = Arr::only($assessment, ['decision', 'source_reference', 'quote', 'notes']);
            }
        }

        return $report;
    }
}
