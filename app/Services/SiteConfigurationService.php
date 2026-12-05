<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Models\Category;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Setting;
use App\Support\PublicNavigation;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages public vs private website settings, localized menus, and cache invalidation.
 */
class SiteConfigurationService
{
    public function __construct(
        private readonly LocaleResolverService $localeResolver,
        private readonly AuditLogService $auditLogs
    ) {}

    /**
     * Retrieve only explicitly public, non-sensitive configuration for a locale.
     *
     * @return array{
     *     locale: array{code: string, name: string, native_name: string, direction: string, is_default: bool},
     *     active_locales: list<array<string, mixed>>,
     *     settings: array<string, mixed>,
     *     navigation: array<string, list<array<string, mixed>>>
     * }
     */
    public function getPublicBundle(?string $requestedLocale = null): array
    {
        $activeLocales = $this->localeResolver->activeLocales();
        $locale = $this->localeResolver->resolve($requestedLocale, $activeLocales);
        $bundle = $this->cachedPublicConfiguration($locale['code']);
        $default = $this->localeResolver->resolve(null, $activeLocales)['code'];

        return [
            'locale' => $locale,
            'active_locales' => $activeLocales->map(fn (Locale $item): array => [
                'code' => $item->code,
                'name' => $item->name,
                'native_name' => $item->native_name,
                'direction' => $item->direction,
                'is_default' => $item->code === $default,
            ])->values()->all(),
        ] + $bundle;
    }

    private function cachedPublicConfiguration(string $locale): array
    {
        try {
            $key = $this->publicCacheKey($locale);
            $cached = $key === null ? null : Cache::get($key);
        } catch (Exception $exception) {
            report($exception);

            return $this->loadPublicConfiguration($locale);
        }

        if (is_array($cached)) {
            return $cached;
        }

        $bundle = $this->loadPublicConfiguration($locale);
        if ($key !== null) {
            try {
                Cache::put($key, $bundle, now()->addMinutes(15));
            } catch (Exception $exception) {
                report($exception);
            }
        }

        return $bundle;
    }

    private function loadPublicConfiguration(string $locale): array
    {
        // Strictly filter out private and sensitive operational configuration.
        $rawSettings = Setting::query()
            ->where('is_public', true)
            ->where('is_sensitive', false)
            ->whereIn('scope_key', ['global', $locale])
            ->orderByRaw("CASE WHEN scope_key = 'global' THEN 0 ELSE 1 END")
            ->get(['key', 'scope_key', 'value_type', 'value']);

        $settings = [];
        foreach ($rawSettings as $setting) {
            $settings[$setting->key] = $this->castSettingValue($setting->value, $setting->value_type);
        }

        $navItems = NavigationItem::query()
            ->where('locale', $locale)
            ->where('is_enabled', true)
            ->orderBy('menu_group')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['menu_group', 'label', 'route_key', 'url', 'open_in_new_tab']);

        $pageKeys = $navItems->pluck('route_key')->filter(fn (?string $key) => $key !== null && PublicNavigation::requiresPublishedPage($key))->unique();
        $publishedPages = $pageKeys->isEmpty() ? collect() : Page::query()
            ->whereIn('route_key', $pageKeys)
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale))
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)->select('page_id', 'slug')])
            ->get(['id', 'route_key'])->keyBy('route_key');
        $categorySlugs = $navItems->pluck('url')->filter(fn ($url) => is_string($url) && preg_match('~\A/category/[^/?#]+\z~', $url))
            ->map(fn ($url) => rawurldecode(substr($url, strlen('/category/'))))->unique()->values();
        $categories = $categorySlugs->isEmpty() ? collect() : Category::query()->active()
            ->whereIn('slug', $categorySlugs)
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->get()->keyBy('slug');

        $navigation = [];
        foreach ($navItems as $item) {
            if ($item->route_key !== null && PublicNavigation::requiresPublishedPage($item->route_key) && ! $publishedPages->has($item->route_key)) {
                continue;
            }
            $url = $item->url;
            if (is_string($url) && preg_match('~\A/category/([^/?#]+)\z~', $url, $path)) {
                $category = $categories->get(rawurldecode($path[1]));
                $translation = $category?->translations->first();
                if ($category === null || $translation?->is_active === false) {
                    continue;
                }
                $url = '/category/'.rawurlencode($translation?->slug ?? $category->slug);
            }
            $navigation[$item->menu_group][] = [
                'label' => $item->label,
                'route_key' => $item->route_key,
                'page_slug' => $publishedPages->get($item->route_key)?->translations->first()?->slug,
                'url' => $url,
                'open_in_new_tab' => (bool) $item->open_in_new_tab,
            ];
        }

        return [
            'settings' => $settings,
            'navigation' => $navigation,
        ];
    }

    /**
     * Retrieve an internal/private operational setting value server-side only.
     */
    public function getOperationalSetting(string $key, string $scopeKey = 'global', mixed $default = null): mixed
    {
        $setting = Setting::query()
            ->where('key', $key)
            ->where('scope_key', $scopeKey)
            ->first(['value_type', 'value']);

        if ($setting === null) {
            return $default;
        }

        return $this->castSettingValue($setting->value, $setting->value_type);
    }

    /**
     * Read existing operational settings without treating a missing key as a stored value.
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public function getOperationalSettings(array $keys, string $scopeKey = 'global'): array
    {
        if ($keys === []) {
            return [];
        }

        $records = Setting::query()
            ->where('scope_key', $scopeKey)
            ->whereIn('key', $keys)
            ->get(['key', 'value_type', 'value']);

        $settings = [];
        foreach ($records as $record) {
            $settings[$record->key] = $this->castSettingValue($record->value, $record->value_type);
        }

        return $settings;
    }

    /**
     * Persist a setting atomically, audit the change, and invalidate affected public caches.
     *
     * @param  array{
     *     group?: string,
     *     locale?: string|null,
     *     scope_key?: string,
     *     value_type?: string,
     *     is_public?: bool,
     *     is_sensitive?: bool,
     *     validation_rule?: string|null
     * }  $metadata
     */
    public function upsertSetting(
        string $key,
        mixed $value,
        array $metadata = [],
        ?int $actorId = null,
        ?string $correlationId = null
    ): Setting {
        $scopeKey = $metadata['scope_key'] ?? ($metadata['locale'] ?? 'global');
        $valueType = $metadata['value_type'] ?? 'string';
        $serialized = is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        $setting = DB::transaction(function () use ($key, $scopeKey, $valueType, $serialized, $metadata, $actorId, $correlationId): Setting {
            $record = Setting::updateOrCreate(['key' => $key, 'scope_key' => $scopeKey], [
                'group' => $metadata['group'] ?? 'general',
                'locale' => $metadata['locale'] ?? null,
                'value_type' => $valueType,
                'value' => $serialized,
                'is_public' => (bool) ($metadata['is_public'] ?? false),
                'is_sensitive' => (bool) ($metadata['is_sensitive'] ?? false),
                'validation_rule' => $metadata['validation_rule'] ?? null,
                'updated_by' => $actorId,
            ]);

            $this->auditLogs->record(
                action: 'setting.upserted',
                entityType: 'setting',
                entityId: $record->id,
                changes: [
                    'key' => $key,
                    'scope_key' => $scopeKey,
                    'is_public' => $record->is_public,
                    'value' => $record->is_sensitive ? '[REDACTED]' : $serialized,
                ],
                actorId: $actorId,
                actorType: $actorId !== null ? 'user' : 'system',
                correlationId: $correlationId
            );

            return $record;
        });

        if ($setting->is_public || ! $setting->wasRecentlyCreated) {
            if ($scopeKey === 'global') {
                $this->invalidateAllPublicConfigCaches();
            } else {
                $this->invalidatePublicConfigCache($scopeKey);
            }
        }

        return $setting;
    }

    /**
     * Remove a public non-sensitive setting and invalidate the public configuration cache.
     */
    public function forgetPublicSetting(
        string $key,
        string $scopeKey = 'global',
        ?int $actorId = null,
        ?string $correlationId = null
    ): void {
        $setting = Setting::query()->where('key', $key)->where('scope_key', $scopeKey)->first();
        if ($setting === null) {
            return;
        }

        if ($setting->is_sensitive || ! $setting->is_public) {
            throw ValidationException::withMessages([
                'key' => 'Only public non-sensitive settings can be cleared.',
            ]);
        }

        $id = $setting->id;
        DB::transaction(function () use ($setting, $key, $scopeKey, $actorId, $correlationId, $id): void {
            $setting->delete();
            $this->auditLogs->record(
                action: 'setting.forgotten',
                entityType: 'setting',
                entityId: $id,
                changes: ['key' => $key, 'scope_key' => $scopeKey],
                actorId: $actorId,
                actorType: $actorId !== null ? 'user' : 'system',
                correlationId: $correlationId
            );
        });

        if ($scopeKey === 'global') {
            $this->invalidateAllPublicConfigCaches();
        } else {
            $this->invalidatePublicConfigCache($scopeKey);
        }
    }

    /**
     * Resolve an active redirect mapping for a given path and locale.
     */
    public function resolveActiveRedirect(string $locale, string $path): ?Redirect
    {
        return Redirect::query()
            ->where('locale', $locale)
            ->where('old_path', $path)
            ->where('is_active', true)
            ->first(['id', 'locale', 'old_path', 'destination_path', 'status_code']);
    }

    public function invalidatePublicConfigCache(string $locale): void
    {
        DB::afterCommit(fn () => $this->discardPublicConfigGeneration($locale));
    }

    public function invalidateAllPublicConfigCaches(): void
    {
        DB::afterCommit(function (): void {
            foreach (Locale::pluck('code')->push((string) config('app.locale', 'en'))->unique() as $locale) {
                $this->discardPublicConfigGeneration($locale);
            }
        });
    }

    public function publicCacheKey(string $locale): ?string
    {
        $base = $this->publicCachePrefix($locale);
        $marker = $base.':generation';
        $generation = Cache::get($marker);
        if ($generation === null) {
            // A missing marker must never make an earlier bundle reachable again.
            $candidate = (string) Str::uuid();
            $generation = Cache::add($marker, $candidate, 3600) ? $candidate : Cache::get($marker);
        }

        return is_string($generation) && Str::isUuid($generation) ? $base.':'.$generation : null;
    }

    private function discardPublicConfigGeneration(string $locale): void
    {
        $base = $this->publicCachePrefix($locale);
        $marker = $base.':generation';
        $previous = Cache::get($marker);
        Cache::forget($marker);
        if (is_string($previous)) {
            Cache::forget($base.':'.$previous);
        }
    }

    private function publicCachePrefix(string $locale): string
    {
        return 'site_config:'.strtolower($locale).':public';
    }

    private function castSettingValue(?string $value, string $valueType): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($valueType) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($value, true),
            'media_id' => (int) $value,
            default => $value,
        };
    }
}
