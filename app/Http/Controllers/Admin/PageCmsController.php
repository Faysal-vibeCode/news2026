<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\SavePageRequest;
use App\Models\Media;
use App\Models\Page;
use App\Services\PageCmsService;
use App\Services\SiteConfigurationService;
use App\Support\CmsContent;
use App\Support\PublicMediaPresenter;
use App\Support\PublicSitePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PageCmsController extends Controller
{
    private const POLICY_DRAFTS = ['cookie-policy', 'copyright-takedown', 'disclaimer', 'advertising-policy', 'ai-content-disclosure'];

    private const LEGAL_LINKS = [
        'about' => 'About', 'terms' => 'Terms and Conditions', 'privacy-policy' => 'Privacy Policy', 'contact' => 'Contact Us',
    ];

    public function legal()
    {
        $pages = Page::whereIn('route_key', array_keys(self::LEGAL_LINKS))->get(['id', 'route_key', 'status'])->keyBy('route_key');

        return view('admin.settings.legal', ['labels' => self::LEGAL_LINKS, 'pages' => $pages]);
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Page::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])], 'page' => ['nullable', 'integer', 'between:1,10000']]);
        $pages = Page::with(['translations', 'currentRevision'])->when($filters['q'] ?? null, fn ($q, $v) => $q->where('route_key', 'like', '%'.addcslashes($v, '\\%_').'%'))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->orderBy('route_key')->paginate(20)->withQueryString();

        $existingPolicyKeys = Page::query()->whereIn('route_key', array_map(fn ($key) => 'page.'.$key, self::POLICY_DRAFTS))->pluck('route_key')->all();
        $policyDrafts = array_filter(self::POLICY_DRAFTS, fn ($key) => ! in_array('page.'.$key, $existingPolicyKeys, true));

        return view('admin.cms.pages.index', compact('pages', 'filters', 'policyDrafts'));
    }

    public function create(Request $request, PageCmsService $cms)
    {
        Gate::authorize('pages.manage');
        $preset = $request->validate(['policy' => ['nullable', Rule::in(self::POLICY_DRAFTS)]])['policy'] ?? null;

        return $this->form($request, new Page, $cms, $preset);
    }

    public function edit(Request $request, Page $page, PageCmsService $cms)
    {
        Gate::authorize('update', $page);
        $cms->assertEditable($page);

        return $this->form($request, $page, $cms);
    }

    private function form(Request $request, Page $page, PageCmsService $cms, ?string $preset = null)
    {
        $request->validate(['locale' => ['nullable', 'string', CmsContent::localeRule()]]);
        $locale = $request->query('locale', 'en');
        $copy = $page->exists ? $cms->workingCopy($page) : ['translations' => [], 'sections' => [], 'status' => 'draft'];
        if ($preset !== null) {
            $copy['translations'][$locale] = ['title' => __('footer.policies_drafts.'.$preset, [], $locale), 'slug' => $preset, 'robots_directive' => 'noindex,nofollow'];
        }

        $mediaOptions = Media::where('processing_status', 'ready')->where(function ($query): void {
            $query->where(fn ($public) => $public->where('visibility', 'public')->where('rights_status', 'cleared'));
            if (Gate::allows('media.manage')) {
                $query->orWhere('visibility', 'private');
            }
        })->orderByDesc('id')->limit(200)->get(['id', 'alt_text', 'original_filename']);

        return view('admin.cms.pages.edit', compact('page', 'locale', 'copy', 'mediaOptions', 'preset') + ['locales' => CmsContent::locales(), 'revisions' => $page->exists ? $page->revisions()->with('editor:id,name')->reorder('revision_no', 'desc')->paginate(10, ['*'], 'history_page') : collect()]);
    }

    public function store(SavePageRequest $request, PageCmsService $cms)
    {
        $page = $cms->save(null, $request->validated(), $request->user());

        return to_route('admin.pages.edit', ['page' => $page, 'locale' => $request->validated('locale')])->with('status', 'Page draft saved.');
    }

    public function update(SavePageRequest $request, Page $page, PageCmsService $cms)
    {
        $cms->save($page, $request->validated(), $request->user());

        return to_route('admin.pages.edit', ['page' => $page, 'locale' => $request->validated('locale')])->with('status', 'Page draft saved. Publish after review to update the public page.');
    }

    public function action(Request $request, Page $page, string $action, PageCmsService $cms)
    {
        $data = $request->validate(['revision_id' => ['required', 'integer', 'min:0'], 'confirm' => ['required', Rule::in(['yes'])], 'reviewed' => ['nullable', Rule::in(['yes'])], 'notes' => CmsContent::plainRules(255, true)]);
        $result = $cms->action($page, $action, $data, $request->user());

        return $result ? to_route('admin.pages.edit', $page)->with('status', 'Page action completed: '.$action.'.') : to_route('admin.pages.index')->with('status', 'Unpublished optional page deleted.');
    }

    public function preview(Request $request, Page $page, PageCmsService $cms)
    {
        Gate::authorize('view', $page);
        $request->validate(['locale' => ['nullable', 'string', CmsContent::localeRule()]]);
        $locale = $request->query('locale', 'en');
        $copy = $cms->workingCopy($page);
        $translation = $copy['translations'][$locale] ?? null;
        abort_unless($translation, 404);
        app()->setLocale($locale);
        $site = app(PublicSitePresenter::class)->compose(app(SiteConfigurationService::class)->getPublicBundle($locale));
        $media = Media::find($copy['sections'][$locale]['media_id'] ?? null);
        $image = PublicMediaPresenter::imageSet($media);
        if (! $image && $media && Gate::allows('media.manage')) {
            $image = ['url' => route('admin.media.preview', $media), 'alt' => $media->alt_text ?? '', 'width' => $media->width, 'height' => $media->height];
        }

        return view('frontend.pages.show', ['pageImage' => $image, 'pageTitle' => $translation['title'], 'bodyHtml' => $translation['body_sanitized'], 'faqItems' => $copy['sections'][$locale]['faq_items'] ?? [], 'isContact' => $page->route_key === 'contact', 'showCategoryPills' => false, 'publicSite' => $site, 'publicLocale' => $locale, 'publicDirection' => 'ltr', 'isPreview' => true, 'meta' => PublicSitePresenter::document($translation['seo_title'] ?? $translation['title'], $translation['seo_description'] ?? null, url('/'), 'noindex, nofollow')]);
    }
}
