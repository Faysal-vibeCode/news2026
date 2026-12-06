<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\SaveCategoryRequest;
use App\Models\Category;
use App\Services\CategoryCmsService;
use App\Services\ReferenceCategoryCatalog;
use App\Support\CmsContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryCmsController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['active', 'hidden'])], 'page' => ['nullable', 'integer', 'between:1,10000']]);
        $categories = Category::with('translations')->withCount('articles')
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('default_name', 'like', '%'.addcslashes($v, '\\%_').'%'))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->orderBy('sort_order')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.cms.categories.index', compact('categories', 'filters'));
    }

    public function create(Request $request)
    {
        return $this->edit($request, new Category);
    }

    public function edit(Request $request, Category $category)
    {
        $request->validate(['locale' => ['nullable', 'string', CmsContent::localeRule()]]);
        $locale = $request->query('locale', 'en');

        return view('admin.cms.categories.edit', compact('category', 'locale') + ['translation' => $category->exists ? $category->translations()->where('locale', $locale)->first() : null, 'locales' => CmsContent::locales()]);
    }

    public function store(SaveCategoryRequest $request, CategoryCmsService $cms)
    {
        $category = $cms->save(null, $request->validated(), $request->user());

        return to_route('admin.categories.edit', ['category' => $category, 'locale' => $request->validated('locale')])->with('status', 'Category saved.');
    }

    public function addReferenceCatalog(Request $request, ReferenceCategoryCatalog $catalog): RedirectResponse
    {
        $counts = $catalog->add($request->user());

        return to_route('admin.categories.index')->with('status', array_sum($counts) === 0
            ? 'Reference categories and header are already configured.'
            : trans('Added :categories categories, :translations translations and :links header links.', $counts));
    }

    public function update(SaveCategoryRequest $request, Category $category, CategoryCmsService $cms)
    {
        $cms->save($category, $request->validated(), $request->user());

        return to_route('admin.categories.edit', ['category' => $category, 'locale' => $request->validated('locale')])->with('status', 'Category saved.');
    }

    public function destroy(Request $request, Category $category, CategoryCmsService $cms)
    {
        $data = $request->validate(['confirm' => ['required', Rule::in(['yes'])], 'version' => ['required', 'string', 'size:64']]);
        $cms->delete($category, $data['version'], $request->user());

        return to_route('admin.categories.index')->with('status', 'Unused category deleted.');
    }
}
