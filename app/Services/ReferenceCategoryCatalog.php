<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReferenceCategoryCatalog
{
    private const SLUGS = ['ai-news', 'technology', 'business', 'sports', 'entertainment'];

    public function __construct(
        private readonly CategoryCmsService $categories,
        private readonly AdminWebsiteSettingsService $navigation,
        private readonly SiteConfigurationService $site,
    ) {}

    /** @return array{categories: int, translations: int, links: int} */
    public function add(User $actor): array
    {
        Gate::forUser($actor)->authorize('categories.manage');
        Gate::forUser($actor)->authorize('settings.manage');

        return DB::transaction(function () use ($actor): array {
            $locales = Locale::query()->whereIn('code', ['en', 'bn'])->where('is_active', true)
                ->orderBy('code')->lockForUpdate()->pluck('code');
            $counts = ['categories' => 0, 'translations' => 0, 'links' => 0];

            foreach ($locales->sortDesc() as $locale) {
                foreach (self::SLUGS as $index => $slug) {
                    $category = Category::where('slug', $slug)->first();
                    if ($category?->translations()->where('locale', $locale)->exists()) {
                        continue;
                    }

                    $this->categories->save($category, [
                        'version' => $category ? CategoryCmsService::version($category) : null,
                        'locale' => $locale,
                        'name' => $locale === 'en' && $category
                            ? $category->default_name
                            : __('categories.reference.'.$slug, [], $locale),
                        'slug' => $slug,
                        'sort_order' => $category?->sort_order ?? ($index + 1) * 10,
                        'is_active' => $category?->is_active ?? true,
                        'translation_active' => true,
                    ], $actor);
                    $counts['categories'] += $category === null ? 1 : 0;
                    $counts['translations']++;
                }

                $counts['links'] += $this->addMenuLink($actor, $locale, __('interface.home', [], $locale), 0, ['route_key' => 'home']);
                foreach (self::SLUGS as $index => $slug) {
                    $category = Category::where('slug', $slug)->firstOrFail();
                    $translation = $category->translations()->where('locale', $locale)->firstOrFail();
                    if ($category->is_active && $translation->is_active) {
                        $counts['links'] += $this->addMenuLink($actor, $locale, $translation->name, ($index + 1) * 10, ['category_slug' => $slug]);
                    }
                }
                $counts['links'] += $this->addMenuLink($actor, $locale, __('interface.categories', [], $locale), 60, ['route_key' => 'categories']);
                $counts['links'] += $this->addMenuLink($actor, $locale, __('categories.blog', [], $locale), 70, ['route_key' => 'blog.index']);
            }

            if ($counts['links'] > 0) {
                $this->site->invalidateAllPublicConfigCaches();
            }

            return $counts;
        }, 3);
    }

    private function addMenuLink(User $actor, string $locale, string $label, int $order, array $destination): int
    {
        $isCategory = isset($destination['category_slug']);
        $existing = NavigationItem::where('menu_group', 'header')->where('locale', $locale)
            ->where(function ($query) use ($label, $destination, $isCategory): void {
                $query->whereRaw('LOWER(label) = LOWER(?)', [$label]);
                if ($isCategory) {
                    $query->orWhere('url', '/category/'.$destination['category_slug']);
                } else {
                    $query->orWhere('route_key', $destination['route_key']);
                }
            })->exists();

        if ($existing) {
            return 0;
        }

        $this->navigation->storeNavigation($destination + [
            'destination_type' => $isCategory ? 'category' : 'route',
            'menu_group' => 'header',
            'locale' => $locale,
            'label' => $label,
            'sort_order' => $order,
            'is_enabled' => true,
        ], $actor->id);

        return 1;
    }
}
