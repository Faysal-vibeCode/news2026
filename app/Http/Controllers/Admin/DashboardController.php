<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Support\AdminNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $section = $request->route()->getName();
        $states = Article::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $counts = [
            'articles' => (int) $states->sum(),
            'published' => (int) ($states[ArticleStatus::Published->value] ?? 0),
            'drafts' => (int) ($states[ArticleStatus::Draft->value] ?? 0),
            'categories' => Category::query()->count(),
            'pages' => Page::query()->where('status', PageStatus::Published)->count(),
        ];

        $recent = collect();
        if (in_array($section, ['admin.dashboard', 'admin.reports'], true) && Gate::allows('viewAny', Article::class)) {
            $recent = Article::query()->with(['translations:id,article_id,locale,headline,slug'])
                ->latest('id')->limit(8)->get()->map(function (Article $article): array {
                    $copy = $article->translations->firstWhere('locale', 'en') ?? $article->translations->first();

                    return [
                        'headline' => $copy?->headline ?: 'Untitled article',
                        'status' => $article->status->value,
                        'url' => $copy?->slug && $article->status === ArticleStatus::Published
                            && $article->verification_status === VerificationStatus::Verified && $article->published_at?->lte(now())
                            && ($article->story_expires_at === null || $article->story_expires_at->isFuture())
                            ? route($article->content_type->value.'.show', ['slug' => $copy->slug, 'locale' => $copy->locale])
                            : null,
                    ];
                });
        }

        return view('admin.dashboard', [
            'section' => $section, 'counts' => $counts, 'states' => $states, 'recent' => $recent,
            'categoryLinks' => Gate::allows('categories.manage')
                ? Category::query()->orderBy('sort_order')->orderBy('id')->limit(5)->get(['id', 'default_name'])
                : collect(),
        ]);
    }

    public function search(Request $request): View
    {
        $query = $request->validate(['q' => ['required', 'string', 'max:120']])['q'];

        return view('admin.workspace-search', ['query' => $query, 'results' => AdminNavigation::matches(mb_strtolower($query))]);
    }
}
