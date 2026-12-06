<?php

namespace App\Services;

use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Enums\PageStatus;
use App\Models\Category;
use App\Models\Locale;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\CmsContent;
use App\Support\InputSanitizer;
use App\Support\PublicMediaPresenter;
use App\Support\PublicNavigation;
use App\Support\PublicSocialProfile;
use App\Support\PublicUrl;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Authorized global website settings. Writes the existing settings and navigation tables.
 */
class AdminWebsiteSettingsService
{
    /** @var list<string> */
    public const SECTION_KEYS = ['hero', 'categories', 'stories', 'news', 'latest-news', 'all-news'];

    /** @var list<string> */
    public const TITLE_KEYS = ['stories', 'news', 'latest-news', 'all-news'];

    /** @var list<string> */
    public const SEE_ALL_KEYS = ['stories', 'latest-news', 'all-news'];

    /** @var list<string> */
    public const MENU_GROUPS = ['header', 'footer', 'legal', 'social'];

    public function __construct(
        private readonly SiteConfigurationService $settings,
        private readonly AuditLogService $auditLogs
    ) {}

    public function text(string $key): ?string
    {
        $value = $this->settings->getOperationalSetting($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function mediaId(string $key): ?int
    {
        $value = $this->settings->getOperationalSetting($key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public function storedSettings(array $keys): array
    {
        return $this->settings->getOperationalSettings($keys);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveBranding(array $data, ?int $actorId, string $section = 'branding'): void
    {
        DB::transaction(function () use ($data, $actorId, $section): void {
            $fields = [];
            if ($section !== 'logo') {
                $fields += [
                    'site.brand_name' => ['value' => $this->plain($data['brand_name'] ?? null, 'brand_name'), 'group' => 'content'],
                    'site.tagline' => ['value' => $this->plain($data['tagline'] ?? null, 'tagline'), 'group' => 'content'],
                    'site.copyright_text' => ['value' => $this->plain($data['copyright_text'] ?? null, 'copyright_text'), 'group' => 'content'],
                ];
            }
            if ($section !== 'company') {
                foreach (['logo_media_id', 'favicon_media_id'] as $field) {
                    CmsContent::checkMedia($data[$field] ?? null);
                    $fields['site.'.$field] = ['value' => $this->mediaValue($data[$field] ?? null), 'group' => 'content', 'value_type' => 'media_id'];
                }
            }
            $this->syncPublicTexts($fields, $actorId);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveHomepage(array $data, ?int $actorId): void
    {
        $fields = [
            'site.hero_heading' => ['value' => $this->plain($data['hero_heading'] ?? null, 'hero_heading'), 'group' => 'content'],
            'site.hero_supporting_text' => ['value' => $this->plain($data['hero_supporting_text'] ?? null, 'hero_supporting_text'), 'group' => 'content'],
            'site.search_label' => ['value' => $this->plain($data['search_label'] ?? null, 'search_label'), 'group' => 'content'],
            'site.search_placeholder' => ['value' => $this->plain($data['search_placeholder'] ?? null, 'search_placeholder'), 'group' => 'content'],
            'site.search_button_label' => ['value' => $this->plain($data['search_button_label'] ?? null, 'search_button_label'), 'group' => 'content'],
        ];

        $sections = is_array($data['sections'] ?? null) ? $data['sections'] : [];
        foreach (self::TITLE_KEYS as $key) {
            $fields['site.section.'.$key.'.title'] = [
                'value' => $this->plain($sections[$key]['title'] ?? null, 'sections.'.$key.'.title'),
                'group' => 'content',
            ];
        }
        foreach (self::SEE_ALL_KEYS as $key) {
            $fields['site.section.'.$key.'.see_all'] = [
                'value' => $this->plain($sections[$key]['see_all'] ?? null, 'sections.'.$key.'.see_all'),
                'group' => 'content',
            ];
        }

        $flags = [];
        foreach (self::SECTION_KEYS as $key) {
            $flags['site.section.'.$key.'.visible'] = filter_var($sections[$key]['visible'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        DB::transaction(function () use ($fields, $flags, $actorId): void {
            $this->syncPublicTexts($fields, $actorId);
            $this->syncPublicFlags($flags, $actorId);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveFooter(array $data, ?int $actorId): void
    {
        $fields = [
            'site.public_email' => ['value' => $this->plain($data['public_email'] ?? null, 'public_email'), 'group' => 'content'],
            'site.public_phone' => ['value' => $this->plain($data['public_phone'] ?? null, 'public_phone'), 'group' => 'content'],
            'site.public_address' => ['value' => $this->plain($data['public_address'] ?? null, 'public_address'), 'group' => 'content'],
            'site.copyright_text' => ['value' => $this->plain($data['copyright_text'] ?? null, 'copyright_text'), 'group' => 'content'],
        ];
        if (array_key_exists('footer_description', $data)) {
            $fields['site.footer_description'] = ['value' => $this->plain($data['footer_description'], 'footer_description'), 'group' => 'content'];
        }
        $this->syncPublicTexts($fields, $actorId);
    }

    public function addReferenceFooterLinks(?int $actorId): int
    {
        return DB::transaction(function () use ($actorId): int {
            $locales = Locale::query()->whereIn('code', ['en', 'bn'])->where('is_active', true)->orderBy('code')->lockForUpdate()->pluck('code');
            $columns = ['footer' => ['about', 'editorial-policy', 'privacy-policy', 'blog.index', 'rss'], 'legal' => ['contact', 'corrections', 'terms', 'faq']];
            $added = 0;
            foreach ($locales as $locale) {
                $existing = NavigationItem::query()->where('locale', $locale)->whereIn('menu_group', array_keys($columns))->get();
                foreach ($columns as $group => $keys) {
                    foreach ($keys as $index => $key) {
                        $label = __('footer.reference.'.$key, [], $locale);
                        $href = route(PublicNavigation::routeName($key), [], false);
                        if ($existing->contains(fn (NavigationItem $item) => $item->route_key === $key
                            || (($item->url === $href || (is_string($item->url) && PublicUrl::sameOrigin($item->url)))
                                && parse_url((string) $item->url, PHP_URL_PATH) === $href)
                            || ($item->menu_group === $group && mb_strtolower($item->label) === mb_strtolower($label)))) {
                            continue;
                        }
                        $existing->push(NavigationItem::query()->create([
                            'locale' => $locale,
                            'menu_group' => $group,
                            'label' => $label,
                            'route_key' => $key,
                            'sort_order' => ($index + 1) * 10,
                            'is_enabled' => true,
                        ]));
                        $added++;
                    }
                }
            }
            if ($added > 0) {
                $this->auditLogs->record('footer.reference_links_added', 'navigation_item', null, ['count' => $added], $actorId);
            }

            return $added;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSeo(array $data, ?int $actorId): void
    {
        DB::transaction(function () use ($data, $actorId): void {
            CmsContent::checkMedia($data['og_image_media_id'] ?? null);
            $this->syncPublicTexts([
                'site.default_meta_title' => ['value' => $this->plain($data['default_meta_title'] ?? null, 'default_meta_title'), 'group' => 'seo'],
                'site.default_meta_description' => ['value' => $this->plain($data['default_meta_description'] ?? null, 'default_meta_description'), 'group' => 'seo'],
                'site.social_share_title' => ['value' => $this->plain($data['social_share_title'] ?? null, 'social_share_title'), 'group' => 'seo'],
                'site.social_share_description' => ['value' => $this->plain($data['social_share_description'] ?? null, 'social_share_description'), 'group' => 'seo'],
                'site.default_social_media_id' => ['value' => $this->mediaValue($data['og_image_media_id'] ?? null), 'group' => 'seo', 'value_type' => 'media_id'],
            ], $actorId);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function navigationPage(array $filters): LengthAwarePaginator
    {
        $term = mb_substr(trim((string) ($filters['q'] ?? '')), 0, 80);
        $group = in_array($filters['group'] ?? '', self::MENU_GROUPS, true) ? (string) $filters['group'] : null;
        $status = in_array($filters['status'] ?? 'any', ['enabled', 'disabled', 'any'], true) ? (string) ($filters['status'] ?? 'any') : 'any';
        $sort = in_array($filters['sort'] ?? '', ['sort_order', 'label'], true) ? (string) $filters['sort'] : 'sort_order';

        $query = NavigationItem::query();
        if ($term !== '') {
            $query->where('label', 'like', '%'.addcslashes($term, '%_\\').'%');
        }
        if ($group !== null) {
            $query->where('menu_group', $group);
        }
        if ($status === 'enabled') {
            $query->where('is_enabled', true);
        } elseif ($status === 'disabled') {
            $query->where('is_enabled', false);
        }

        return $query->orderBy($sort)->orderBy('id')->paginate(15)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function storeNavigation(array $input, ?int $actorId): NavigationItem
    {
        return DB::transaction(function () use ($input, $actorId): NavigationItem {
            Locale::query()->where('code', $input['locale'])->lockForUpdate()->firstOrFail();
            $payload = $this->navigationPayload($input, null);
            $item = NavigationItem::query()->create($payload);
            $this->auditLogs->record(
                action: 'navigation.created',
                entityType: 'navigation_item',
                entityId: $item->id,
                changes: $payload,
                actorId: $actorId,
                actorType: $actorId !== null ? 'user' : 'system'
            );

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateNavigation(NavigationItem $item, array $input, ?int $actorId): NavigationItem
    {
        return DB::transaction(function () use ($item, $input, $actorId): NavigationItem {
            Locale::query()->where('code', $input['locale'])->lockForUpdate()->firstOrFail();
            $payload = $this->navigationPayload($input, $item->id);
            $item->fill($payload);
            $item->save();
            $this->auditLogs->record(
                action: 'navigation.updated',
                entityType: 'navigation_item',
                entityId: $item->id,
                changes: $payload,
                actorId: $actorId,
                actorType: $actorId !== null ? 'user' : 'system'
            );

            return $item;
        });
    }

    public function deleteNavigation(NavigationItem $item, ?int $actorId): void
    {
        DB::transaction(function () use ($item, $actorId): void {
            $id = $item->id;
            $label = $item->label;
            $item->delete();
            $this->auditLogs->record(
                action: 'navigation.deleted',
                entityType: 'navigation_item',
                entityId: $id,
                changes: ['label' => $label],
                actorId: $actorId,
                actorType: $actorId !== null ? 'user' : 'system'
            );
        });
    }

    /**
     * @return array{type: string, route_key: ?string, category_slug: ?string, external_url: ?string}
     */
    public function inferDestination(NavigationItem $item): array
    {
        if (is_string($item->route_key) && $item->route_key !== '') {
            return ['type' => 'route', 'route_key' => $item->route_key, 'category_slug' => null, 'external_url' => null];
        }

        $url = (string) ($item->url ?? '');
        if (str_starts_with($url, '/category/') && CmsContent::isValidSlug(substr($url, strlen('/category/')))) {
            return ['type' => 'category', 'route_key' => null, 'category_slug' => substr($url, strlen('/category/')), 'external_url' => null];
        }

        return ['type' => 'external', 'route_key' => null, 'category_slug' => null, 'external_url' => $url !== '' ? $url : null];
    }

    /**
     * @return list<array{id: int, label: string, eligible: bool}>
     */
    public function mediaChoices(?int $selectedId = null): array
    {
        $rows = Media::query()
            ->where('visibility', MediaVisibility::Public)
            ->where('rights_status', MediaRightsStatus::Cleared)
            ->whereIn('disk', ['public', config('media.private_disk')])
            ->where('processing_status', 'ready')
            ->where('mime_type', 'like', 'image/%')
            ->orderBy('id')
            ->limit(100)
            ->get();

        $choices = [];
        foreach ($rows as $media) {
            if (PublicMediaPresenter::publicUrl($media) === null) {
                continue;
            }

            $choices[] = [
                'id' => (int) $media->id,
                'label' => is_string($media->original_filename) && $media->original_filename !== ''
                    ? $media->original_filename
                    : 'Image '.$media->id,
                'eligible' => true,
            ];
        }

        if ($selectedId !== null && ! collect($choices)->contains(fn (array $choice): bool => $choice['id'] === $selectedId)) {
            $media = Media::query()->find($selectedId);
            $name = is_string($media?->original_filename) && $media->original_filename !== ''
                ? $media->original_filename
                : 'Image '.$selectedId;
            $choices[] = [
                'id' => $selectedId,
                'label' => $name.' (hidden on the site)',
                'eligible' => false,
            ];
        }

        return $choices;
    }

    public function mediaIsEligible(?int $id): bool
    {
        if ($id === null) {
            return true;
        }

        $media = Media::query()->find($id);

        return $media !== null && PublicMediaPresenter::publicUrl($media) !== null;
    }

    /**
     * @param  array<string, array{value: mixed, group: string, value_type?: string}>  $fields
     */
    private function syncPublicTexts(array $fields, ?int $actorId): void
    {
        DB::transaction(function () use ($fields, $actorId): void {
            foreach ($fields as $key => $field) {
                $value = $field['value'];
                if ($value === null || (is_string($value) && trim($value) === '')) {
                    $this->settings->forgetPublicSetting($key, 'global', $actorId);

                    continue;
                }

                $this->settings->upsertSetting($key, is_string($value) ? trim($value) : $value, [
                    'group' => $field['group'],
                    'value_type' => $field['value_type'] ?? 'string',
                    'is_public' => true,
                    'is_sensitive' => false,
                ], $actorId);
            }
        });
    }

    /**
     * @param  array<string, bool>  $flags
     */
    private function syncPublicFlags(array $flags, ?int $actorId): void
    {
        DB::transaction(function () use ($flags, $actorId): void {
            foreach ($flags as $key => $value) {
                $this->settings->upsertSetting($key, $value, [
                    'group' => 'content',
                    'value_type' => 'boolean',
                    'is_public' => true,
                    'is_sensitive' => false,
                ], $actorId);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function navigationPayload(array $input, ?int $ignoreId): array
    {
        $label = $this->plain($input['label'] ?? null, 'label');
        if ($label === null) {
            throw ValidationException::withMessages(['label' => 'Enter a label.']);
        }

        $locale = (string) ($input['locale'] ?? '');
        $group = (string) ($input['menu_group'] ?? '');
        $type = (string) ($input['destination_type'] ?? '');
        $routeKey = null;
        $url = null;
        $open = filter_var($input['open_in_new_tab'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $enabled = filter_var($input['is_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($type === 'route') {
            $routeKey = (string) ($input['route_key'] ?? '');
            if (! PublicNavigation::hasRouteKey($routeKey) && ! PublicNavigation::isCustomPage($routeKey)) {
                throw ValidationException::withMessages(['route_key' => 'Select a public page.']);
            }
            if (PublicNavigation::requiresPublishedPage($routeKey)) {
                $eligible = Page::query()->where('route_key', $routeKey)
                    ->when($enabled, fn ($query) => $query->where('status', PageStatus::Published)
                        ->whereHas('translations', fn ($translation) => $translation->where('locale', $locale)))
                    ->exists();
                if (! $eligible) {
                    throw ValidationException::withMessages(['route_key' => 'Publish that page in the selected language first.']);
                }
            }
            $open = false;
        } elseif ($type === 'category') {
            $slug = (string) ($input['category_slug'] ?? '');
            if (! CmsContent::isValidSlug($slug)) {
                throw ValidationException::withMessages(['category_slug' => 'Select an active category.']);
            }
            if (! Category::query()->active()->where('slug', $slug)
                ->whereDoesntHave('translations', fn ($query) => $query->where('locale', $locale)->where('is_active', false))
                ->exists()) {
                throw ValidationException::withMessages(['category_slug' => 'Select an active category.']);
            }
            $url = '/category/'.$slug;
            $open = false;
        } elseif ($type === 'external') {
            $raw = trim((string) ($input['external_url'] ?? ''));
            if ($raw === '' || preg_match('/\s|[<>]/', $raw) === 1 || str_contains($raw, '..') || str_contains(strtolower($raw), 'javascript:')) {
                throw ValidationException::withMessages(['external_url' => 'Enter a safe http or https URL.']);
            }
            $normalized = InputSanitizer::normalizeSafeUrl($raw, false, false);
            if ($normalized === null || $this->blockedPublicPath($normalized)) {
                throw ValidationException::withMessages(['external_url' => 'Enter a safe http or https URL.']);
            }
            $url = $normalized;
        } else {
            throw ValidationException::withMessages(['destination_type' => 'Select a destination.']);
        }

        if ($group === 'social' && ($type !== 'external' || ! PublicSocialProfile::valid($url ?? ''))) {
            throw ValidationException::withMessages(['external_url' => 'Enter a supported HTTPS social profile or public channel URL.']);
        }
        $this->assertUniqueLabel($label, $locale, $group, $ignoreId);

        return [
            'menu_group' => $group,
            'locale' => $locale,
            'label' => $label,
            'route_key' => $routeKey,
            'url' => $url,
            'open_in_new_tab' => $type === 'external' && $open,
            'sort_order' => max(0, min(9999, (int) ($input['sort_order'] ?? 0))),
            'is_enabled' => $enabled,
        ];
    }

    private function assertUniqueLabel(string $label, string $locale, string $group, ?int $ignoreId): void
    {
        $query = NavigationItem::query()
            ->where('locale', $locale)
            ->where('menu_group', $group)
            ->whereRaw('LOWER(label) = LOWER(?)', [$label]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'label' => 'A menu item with this label already exists in this group.',
            ]);
        }
    }

    private function blockedPublicPath(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        $path = is_string($path) ? $path : '';
        foreach (['/admin', '/api', '/locale'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    private function plain(mixed $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            throw ValidationException::withMessages([$field => 'Enter plain text.']);
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (preg_match('/[<>]/', $text) === 1) {
            throw ValidationException::withMessages([$field => 'Remove unsupported characters.']);
        }

        return $text;
    }

    private function mediaValue(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        return (int) $value;
    }
}
