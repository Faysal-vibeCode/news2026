<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\ArticleActionRequest;
use App\Http\Requests\Admin\Cms\SaveArticleRequest;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\Media;
use App\Models\ResearchSource;
use App\Models\User;
use App\Services\Ai\EditorImage;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\Research\DiscoveryRegistry;
use App\Services\Research\EditorEvidence;
use App\Services\Research\SourceTransport;
use App\Services\SiteConfigurationService;
use App\Support\CmsContent;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ArticleCmsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Article::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::enum(ArticleStatus::class)],
            'verification' => ['nullable', Rule::enum(VerificationStatus::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'locale' => ['nullable', 'string', CmsContent::localeRule()],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(['updated_at', 'published_at', 'id'])],
            'page' => ['nullable', 'integer', 'between:1,10000'],
        ]);
        $locales = CmsContent::locales();
        $articles = Article::with(['translations', 'category', 'author', 'currentRevision'])
            ->where('content_type', ArticleContentType::News)
            ->when($filters['q'] ?? null, function ($q, $term) use ($locales): void {
                $pattern = '%'.addcslashes($term, '\\%_').'%';
                $q->where(function ($match) use ($pattern, $locales): void {
                    $match->whereHas('translations', fn ($t) => $t->where('headline', 'like', $pattern))
                        ->orWhereHas('currentRevision', function ($revision) use ($pattern, $locales): void {
                            $revision->where(function ($headlines) use ($pattern, $locales): void {
                                foreach ($locales as $locale) {
                                    $headlines->orWhere('snapshot_json->translations->'.$locale->code.'->headline', 'like', $pattern);
                                }
                            });
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('status', $v)->orWhereHas('currentRevision', fn ($r) => $r->where('snapshot_json->status', $v))))
            ->when($filters['verification'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('verification_status', $v)->orWhereHas('currentRevision', fn ($r) => $r->where('snapshot_json->verification_status', $v))))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['author_id'] ?? null, fn ($q, $v) => $q->where('author_id', $v))
            ->when($filters['locale'] ?? null, fn ($q, $locale) => $q->where(fn ($match) => $match
                ->whereHas('translations', fn ($translation) => $translation->where('locale', $locale))
                ->orWhereHas('currentRevision', fn ($revision) => $revision->whereNotNull('snapshot_json->translations->'.$locale.'->headline'))))
            ->when($filters['date'] ?? null, fn ($q, $v) => $q->whereDate('published_at', $v))
            ->orderByDesc($filters['sort'] ?? 'updated_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.cms.articles.library', compact('articles', 'filters', 'locales') + ['categories' => Category::orderBy('sort_order')->get()]);
    }

    public function create(Request $request, ArticleCmsService $cms)
    {
        Gate::authorize('create', Article::class);

        return $this->form($request, new Article, $cms);
    }

    public function edit(Request $request, Article $article, ArticleCmsService $cms)
    {
        Gate::authorize('view', $article);

        return $this->form($request, $article, $cms);
    }

    private function form(Request $request, Article $article, ArticleCmsService $cms)
    {
        $request->validate(['locale' => ['nullable', 'string', CmsContent::localeRule()]]);
        $locale = $request->query('locale', 'en');
        $copy = $article->exists ? $cms->workingCopy($article) : ['article' => ['author_id' => auth()->id(), 'content_type' => 'news'], 'translations' => [], 'sources' => [], 'status' => 'draft'];

        $workspace = $request->routeIs('admin.news-editor.*');
        $editor = $workspace && Gate::allows('ai.manage') ? $this->editorOptions() : [];
        $featured = $copy['article']['featured_media_id'] ?? null;

        return view('admin.cms.articles.edit', compact('article', 'copy', 'locale') + [
            'workspace' => $workspace, 'editor' => $editor, 'featuredImage' => $workspace && $featured && Gate::allows('media.manage') ? Media::find($featured) : null,
            'locales' => CmsContent::locales(), 'categories' => Category::orderBy('sort_order')->get(),
            'authors' => User::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'media' => Media::where('processing_status', 'ready')->where(fn ($q) => $q->where(fn ($q) => $q->where('visibility', 'public')->where('rights_status', 'cleared'))->when(Gate::allows('media.manage'), fn ($q) => $q->orWhere('visibility', 'private')))->where('mime_type', 'like', 'image/%')->orderByDesc('id')->limit(200)->get(),
            'revisions' => $article->exists ? $article->revisions()->with('editor:id,name')->reorder('revision_no', 'desc')->paginate(10, ['*'], 'history_page') : collect(),
        ]);
    }

    private function editorOptions(): array
    {
        $providers = AiProvider::where('is_active', true)->orderBy('display_name')->get()
            ->filter(app(ProviderConfiguration::class)->ready(...))->values();
        $imageModel = config('ai.image_model');
        $imageProviders = Gate::allows('media.manage')
            ? $providers->filter(fn (AiProvider $provider) => app(EditorImage::class)->available($provider, $imageModel))->values()
            : collect();

        return [
            'providers' => $providers, 'imageProviders' => $imageProviders, 'imageModel' => $imageModel,
            'research' => app(EditorEvidence::class)->reviewed(),
            'resourceAvailability' => app(DiscoveryRegistry::class)->availability(),
            'feeds' => ResearchSource::where('is_active', true)->orderBy('name')->get(['id', 'name', 'host']),
            'retrievalEnabled' => config('research.retrieval_enabled') || app(SourceTransport::class)->testOnly(),
            'defaults' => app(ProviderConfiguration::class)->defaults(),
        ];
    }

    public function store(SaveArticleRequest $request, ArticleCmsService $cms)
    {
        $article = $cms->save(null, $request->validated(), $request->user());

        return to_route($request->boolean('workspace') ? 'admin.news-editor.edit' : 'admin.articles.edit', ['article' => $article, 'locale' => $request->validated('locale')])->with('status', 'Article draft saved.');
    }

    public function update(SaveArticleRequest $request, Article $article, ArticleCmsService $cms)
    {
        $cms->save($article, $request->validated(), $request->user());

        return to_route($request->boolean('workspace') ? 'admin.news-editor.edit' : 'admin.articles.edit', ['article' => $article, 'locale' => $request->validated('locale')])->with('status', 'Article revision saved. Verification and approval are required before publication.');
    }

    public function action(ArticleActionRequest $request, Article $article, string $action, ArticleCmsService $cms)
    {
        $result = $cms->action($article, $action, $request->actionData(), $request->user());

        if ($request->routeIs('admin.research.schedule.store')) {
            return to_route('admin.research.schedule')->with('status', 'Post scheduled.');
        }

        $destination = $request->boolean('workspace') ? 'admin.news-editor.edit' : 'admin.articles.edit';
        $parameters = ['article' => $article, 'locale' => $request->validated('editor_locale')];

        return $result ? to_route($destination, $parameters)->with('status', 'Editorial action completed: '.$action.'.') : to_route('admin.articles.index')->with('status', 'Unpublished article deleted.');
    }

    public function preview(Request $request, Article $article, ArticleCmsService $cms)
    {
        Gate::authorize('view', $article);
        $request->validate(['locale' => ['nullable', 'string', CmsContent::localeRule()]]);
        $locale = $request->query('locale', 'en');
        $copy = $cms->workingCopy($article);
        abort_unless(isset($copy['translations'][$locale]), 404);
        app()->setLocale($locale);
        $preview = new Article($copy['article']);
        $preview->setRelation('translations', collect([new ArticleTranslation($copy['translations'][$locale])]));
        $preview->setRelation('author', User::find($copy['article']['author_id']));
        $preview->setRelation('category', Category::with('translations')->find($copy['article']['category_id']));
        $preview->setRelation('featuredMedia', Media::find($copy['article']['featured_media_id'] ?? null));
        $preview->setRelation('sources', collect($copy['sources'])->map(fn ($s) => new ArticleSource($s)));
        $detail = PublicArticlePresenter::detail($preview, $locale);
        if (! $detail['image_url'] && $preview->featuredMedia && Gate::allows('media.manage')) {
            $detail['image_url'] = route('admin.media.preview', $preview->featuredMedia);
            $detail['image_set'] = [];
        }
        unset($detail['json_ld']);
        $site = app(PublicSitePresenter::class)->compose(app(SiteConfigurationService::class)->getPublicBundle($locale));

        return view('frontend.articles.show', ['article' => $detail, 'related' => [], 'showCategoryPills' => false, 'publicSite' => $site, 'publicLocale' => $locale, 'publicDirection' => 'ltr', 'isPreview' => true, 'meta' => PublicSitePresenter::document($detail['headline'], $detail['summary'], $detail['url'], 'noindex, nofollow')]);
    }
}
