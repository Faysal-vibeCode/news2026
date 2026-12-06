<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\DeleteNavigationItemRequest;
use App\Http\Requests\Admin\Settings\SaveNavigationItemRequest;
use App\Http\Requests\Admin\Settings\UpdateBrandingRequest;
use App\Http\Requests\Admin\Settings\UpdateFooterRequest;
use App\Http\Requests\Admin\Settings\UpdateHomepageRequest;
use App\Http\Requests\Admin\Settings\UpdateSeoRequest;
use App\Models\Category;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Redirect;
use App\Services\AdminWebsiteSettingsService;
use App\Services\AuditLogService;
use App\Services\LocaleResolverService;
use App\Services\PublicContentRedirect;
use App\Services\PublicContentResolverService;
use App\Support\PublicNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Authorized global website settings. News, media upload, AI, social accounts, and ads stay closed.
 */
class WebsiteSettingsController extends Controller
{
    public function __construct(
        private readonly AdminWebsiteSettingsService $settings,
        private readonly PublicContentResolverService $content
    ) {}

    public function branding(Request $request): View
    {
        $section = match (true) {
            $request->routeIs('admin.settings.company') => 'company',
            $request->routeIs('admin.settings.logo') => 'logo',
            default => 'branding',
        };
        $showCompany = $section !== 'logo';
        $showLogo = $section !== 'company';
        $logoId = $showLogo ? $this->settings->mediaId('site.logo_media_id') : null;
        $faviconId = $showLogo ? $this->settings->mediaId('site.favicon_media_id') : null;

        return view('admin.settings.branding', [
            'section' => $section,
            'showCompany' => $showCompany,
            'showLogo' => $showLogo,
            'brandName' => $showCompany ? $this->settings->text('site.brand_name') : null,
            'tagline' => $showCompany ? $this->settings->text('site.tagline') : null,
            'copyright' => $showCompany ? $this->settings->text('site.copyright_text') : null,
            'logoId' => $logoId,
            'faviconId' => $faviconId,
            'logoChoices' => $showLogo ? $this->settings->mediaChoices($logoId) : [],
            'faviconChoices' => $showLogo ? $this->settings->mediaChoices($faviconId) : [],
            'logoHidden' => $logoId !== null && ! $this->settings->mediaIsEligible($logoId),
            'faviconHidden' => $faviconId !== null && ! $this->settings->mediaIsEligible($faviconId),
        ]);
    }

    public function updateBranding(UpdateBrandingRequest $request): RedirectResponse
    {
        $section = $request->section();
        $this->settings->saveBranding($request->validated(), $request->user()?->id, $section);
        $message = match ($section) {
            'company' => 'Company settings saved.',
            'logo' => 'Logo settings saved.',
            default => 'Branding settings saved.',
        };

        return to_route('admin.settings.'.$section)->with('status', $message);
    }

    public function navigation(Request $request): View
    {
        return view('admin.settings.navigation', $this->navigationView($request));
    }

    public function storeNavigation(SaveNavigationItemRequest $request): RedirectResponse
    {
        $this->settings->storeNavigation($request->validated(), $request->user()?->id);

        return redirect()
            ->route($this->navigationDestination($request))
            ->with('status', 'Navigation item saved.');
    }

    public function editNavigation(Request $request, NavigationItem $navigationItem): View
    {
        return view('admin.settings.navigation', $this->navigationView($request, $navigationItem));
    }

    public function updateNavigation(SaveNavigationItemRequest $request, NavigationItem $navigationItem): RedirectResponse
    {
        $destination = $this->navigationDestination($request);
        abort_if($destination !== 'admin.settings.navigation' && $navigationItem->menu_group !== 'social', 404);
        $this->settings->updateNavigation($navigationItem, $request->validated(), $request->user()?->id);

        return redirect()
            ->route($destination)
            ->with('status', 'Navigation item saved.');
    }

    public function destroyNavigation(DeleteNavigationItemRequest $request, NavigationItem $navigationItem): RedirectResponse
    {
        $destination = $this->navigationDestination($request);
        abort_if($destination !== 'admin.settings.navigation' && $navigationItem->menu_group !== 'social', 404);
        $this->settings->deleteNavigation($navigationItem, $request->user()?->id);

        return redirect()
            ->route($destination)
            ->with('status', 'Navigation item deleted.');
    }

    public function homepage(): View
    {
        $keys = [
            'site.hero_heading',
            'site.hero_supporting_text',
            'site.search_label',
            'site.search_placeholder',
            'site.search_button_label',
        ];
        foreach (AdminWebsiteSettingsService::SECTION_KEYS as $key) {
            $keys[] = 'site.section.'.$key.'.visible';
            if (in_array($key, AdminWebsiteSettingsService::TITLE_KEYS, true)) {
                $keys[] = 'site.section.'.$key.'.title';
            }
            if (in_array($key, AdminWebsiteSettingsService::SEE_ALL_KEYS, true)) {
                $keys[] = 'site.section.'.$key.'.see_all';
            }
        }

        $stored = $this->settings->storedSettings($keys);
        $chrome = $this->content->homeChrome((string) app()->getLocale(), $stored);
        $sections = [];
        foreach (AdminWebsiteSettingsService::SECTION_KEYS as $key) {
            $titleKey = 'site.section.'.$key.'.title';
            $seeAllKey = 'site.section.'.$key.'.see_all';
            $sections[$key] = [
                'visible' => (bool) ($chrome['sections'][$key]['visible'] ?? true),
                'title' => array_key_exists($titleKey, $stored)
                    ? $this->settings->text($titleKey)
                    : ($chrome['sections'][$key]['title'] ?? null),
                'see_all' => array_key_exists($seeAllKey, $stored)
                    ? $this->settings->text($seeAllKey)
                    : ($chrome['sections'][$key]['see_all'] ?? null),
            ];
        }

        return view('admin.settings.homepage', [
            'heroHeading' => $this->settings->text('site.hero_heading'),
            'heroSupporting' => $this->settings->text('site.hero_supporting_text'),
            'searchLabel' => $this->settings->text('site.search_label'),
            'searchPlaceholder' => $this->settings->text('site.search_placeholder'),
            'searchButton' => $this->settings->text('site.search_button_label'),
            'sections' => $sections,
        ]);
    }

    public function updateHomepage(UpdateHomepageRequest $request): RedirectResponse
    {
        $this->settings->saveHomepage($request->validated(), $request->user()?->id);

        return redirect()
            ->route('admin.settings.homepage')
            ->with('status', 'Homepage settings saved.');
    }

    public function followUs(?NavigationItem $navigationItem = null): View
    {
        abort_if($navigationItem?->exists && $navigationItem->menu_group !== 'social', 404);

        return view('admin.settings.follow-us', $this->socialLinksView($navigationItem));
    }

    private function socialLinksView(?NavigationItem $navigationItem = null): array
    {
        return [
            'editing' => $navigationItem?->exists ? $navigationItem : null,
            'items' => NavigationItem::where('menu_group', 'social')->orderBy('sort_order')->orderBy('id')->paginate(20),
            'locales' => Locale::where('is_active', true)->orderBy('sort_order')->get(),
        ];
    }

    public function footer(): View
    {
        return view('admin.settings.footer', [
            'description' => $this->settings->text('site.footer_description'),
            'email' => $this->settings->text('site.public_email'),
            'phone' => $this->settings->text('site.public_phone'),
            'address' => $this->settings->text('site.public_address'),
            'copyright' => $this->settings->text('site.copyright_text'),
        ] + $this->socialLinksView());
    }

    public function updateFooter(UpdateFooterRequest $request): RedirectResponse
    {
        $this->settings->saveFooter($request->validated(), $request->user()?->id);

        return redirect()
            ->route('admin.settings.footer')
            ->with('status', 'Footer settings saved.');
    }

    public function addFooterReferenceLinks(Request $request): RedirectResponse
    {
        $added = $this->settings->addReferenceFooterLinks($request->user()->id);

        return to_route('admin.settings.footer')->with('status', $added === 0
            ? 'Reference footer links are already configured.'
            : trans_choice('{1} Added :count reference footer link.|[2,*] Added :count reference footer links.', $added));
    }

    private function navigationDestination(Request $request): string
    {
        return match (true) {
            $request->routeIs('admin.social.urls.*') => 'admin.social.urls',
            $request->routeIs('admin.settings.footer.follow-us.*') => 'admin.settings.footer.follow-us',
            default => 'admin.settings.navigation',
        };
    }

    public function searchDefaults(LocaleResolverService $locales): View
    {
        $imageId = $this->settings->mediaId('site.default_social_media_id');

        return view('admin.settings.search-defaults', [
            'brandName' => $this->settings->text('site.brand_name'),
            'metaTitle' => $this->settings->text('site.default_meta_title'),
            'metaDescription' => $this->settings->text('site.default_meta_description'),
            'socialTitle' => $this->settings->text('site.social_share_title'),
            'socialDescription' => $this->settings->text('site.social_share_description'),
            'socialImageId' => $imageId,
            'socialImageChoices' => $this->settings->mediaChoices($imageId),
            'redirects' => Redirect::query()->orderByDesc('id')->paginate(15, pageName: 'redirect_page'),
            'redirectLocales' => $locales->activeLocales(),
        ]);
    }

    public function saveRedirect(Request $request, PublicContentRedirect $content, AuditLogService $audit): RedirectResponse
    {
        $input = $request->validate([
            'redirect_locale' => ['required', 'string', 'max:16', Rule::exists('locales', 'code')->where('is_active', true)],
            'old_path' => ['required', 'string', 'max:190'],
            'destination_path' => ['required', 'string', 'max:500'],
            'status_code' => ['required', 'integer', Rule::in([301, 302, 307, 308])],
            'redirect_active' => ['required', 'boolean'],
        ]);
        $mapping = $content->mapping($input['old_path'], $input['destination_path'], $input['redirect_locale'], (bool) $input['redirect_active']);
        if ($mapping === null) {
            throw ValidationException::withMessages(['destination_path' => 'Use different local paths in the same content section and a published destination for an active redirect.']);
        }

        $row = $mapping + ['locale' => $input['redirect_locale'], 'status_code' => $input['status_code'], 'is_active' => (bool) $input['redirect_active']];
        DB::transaction(function () use ($row, $request, $audit): void {
            Redirect::query()->upsert([$row], ['locale', 'old_path'], ['destination_path', 'status_code', 'is_active']);
            $id = Redirect::query()->where('locale', $row['locale'])->where('old_path', $row['old_path'])->value('id');
            $audit->record('seo.redirect.saved', 'redirect', $id, ['locale' => $row['locale'], 'status_code' => $row['status_code'], 'is_active' => $row['is_active']], $request->user()->id);
        });

        return to_route('admin.settings.search-defaults')->with('status', 'Redirect mapping saved.');
    }

    public function updateSeo(UpdateSeoRequest $request): RedirectResponse
    {
        $this->settings->saveSeo($request->validated(), $request->user()?->id);

        return redirect()
            ->route('admin.settings.search-defaults')
            ->with('status', 'SEO settings saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function navigationView(Request $request, ?NavigationItem $editing = null): array
    {
        $customPages = Page::query()->where('route_key', 'like', 'page.%')
            ->where(fn ($query) => $query->where('status', PageStatus::Published)->orWhere('route_key', $editing?->route_key))
            ->with('translations:id,page_id,locale,title')->orderBy('route_key')->get(['id', 'route_key']);
        $pageOptions = $customPages->mapWithKeys(fn (Page $page) => [
            $page->route_key => $page->translations->firstWhere('locale', 'en')?->title ?? $page->translations->first()?->title ?? $page->route_key,
        ]);

        return [
            'items' => $this->settings->navigationPage($request->query()),
            'editing' => $editing,
            'destination' => $editing !== null
                ? $this->settings->inferDestination($editing)
                : ['type' => 'route', 'route_key' => 'home', 'category_slug' => null, 'external_url' => null],
            'locales' => Locale::query()->where('is_active', true)->orderBy('code')->get(['code', 'name']),
            'categories' => Category::query()->active()->get(['id', 'slug', 'default_name']),
            'routeOptions' => PublicNavigation::routeOptions() + $pageOptions->all(),
            'filters' => [
                'q' => mb_substr(trim((string) $request->query('q', '')), 0, 80),
                'group' => (string) $request->query('group', ''),
                'status' => (string) $request->query('status', 'any'),
                'sort' => (string) $request->query('sort', 'sort_order'),
            ],
        ];
    }
}
