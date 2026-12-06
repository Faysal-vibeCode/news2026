<?php

namespace App\Services;

use App\Exceptions\DomainConflictException;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\NavigationItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CategoryCmsService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly SiteConfigurationService $site,
    ) {}

    public static function version(Category $category): string
    {
        $persisted = $category->fresh();

        return hash('sha256', json_encode([$persisted->getAttributes(), $persisted->translations()->orderBy('id')->get()->map->getAttributes()->all()], JSON_THROW_ON_ERROR));
    }

    public function save(?Category $record, array $data, User $actor): Category
    {
        Gate::forUser($actor)->authorize('categories.manage');

        return DB::transaction(function () use ($record, $data, $actor) {
            $category = $record ? Category::whereKey($record->id)->lockForUpdate()->firstOrFail() : new Category;
            if ($category->exists && self::version($category) !== ($data['version'] ?? null)) {
                throw new DomainConflictException('This category changed. Reload before saving.');
            }
            $duplicate = CategoryTranslation::where('locale', $data['locale'])->where('slug', $data['slug'])
                ->when($category->exists, fn ($q) => $q->where('category_id', '!=', $category->id))->exists();
            $baseDuplicate = Category::where('slug', $data['slug'])->when($category->exists, fn ($q) => $q->whereKeyNot($category->id))->exists();
            if ($duplicate || $baseDuplicate) {
                throw ValidationException::withMessages(['slug' => 'This category slug is already in use.']);
            }
            $translation = $category->exists ? $category->translations()->where('locale', $data['locale'])->first() : null;
            if ($category->exists && $category->articles()->whereNotNull('published_at')->exists()
                && (($translation && $translation->slug !== $data['slug']) || (! $translation && $category->slug !== $data['slug'] && $data['locale'] === 'en'))) {
                throw ValidationException::withMessages(['slug' => 'Keep the existing slug for a category with publication history.']);
            }
            $previousSlug = $category->getOriginal('slug');
            if (! $category->exists || $data['locale'] === 'en') {
                $category->default_name = $data['name'];
                $category->slug = $data['slug'];
            }
            $category->fill(Arr::only($data, ['sort_order', 'is_active']));
            $category->save();
            if ($previousSlug !== null && $previousSlug !== $category->slug) {
                NavigationItem::whereNull('route_key')->where('url', '/category/'.$previousSlug)
                    ->update(['url' => '/category/'.$category->slug]);
            }
            $category->translations()->updateOrCreate(['locale' => $data['locale']], Arr::only($data, ['name', 'slug', 'description', 'seo_title', 'seo_description']) + ['is_active' => $data['translation_active']]);
            $this->audit->record('category.saved', 'category', $category->id, ['locale' => $data['locale']], $actor->id);
            DB::afterCommit(fn () => $this->site->invalidateAllPublicConfigCaches());

            return $category->refresh();
        }, 3);
    }

    public function delete(Category $record, string $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('categories.manage');
        DB::transaction(function () use ($record, $version, $actor): void {
            $category = Category::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if (self::version($category) !== $version) {
                throw new DomainConflictException('This category changed. Reload before deleting.');
            }
            if ($category->articles()->exists()) {
                throw ValidationException::withMessages(['category' => 'This category is in use. Reassign articles or hide the category.']);
            }
            $this->audit->record('category.deleted', 'category', $category->id, [], $actor->id);
            $category->delete();
            DB::afterCommit(fn () => $this->site->invalidateAllPublicConfigCaches());
        });
    }
}
