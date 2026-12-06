<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Administrative overview. Counts come from stored records. Editing articles stays in Phase 08.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $recent = Article::query()
            ->with(['translations' => function ($query): void {
                $query->select('id', 'article_id', 'locale', 'headline', 'slug');
            }])
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(function (Article $article): array {
                $translation = $article->translations->firstWhere('locale', 'en')
                    ?? $article->translations->first();
                $headline = is_string($translation?->headline) && trim($translation->headline) !== ''
                    ? $translation->headline
                    : 'Untitled article';

                return [
                    'headline' => $headline,
                    'status' => $article->status instanceof ArticleStatus ? $article->status->value : (string) $article->status,
                    'view_url' => $this->publicViewUrl($article, is_string($translation?->slug) ? $translation->slug : null),
                ];
            });

        return view('admin.dashboard', [
            'user' => $user->loadMissing('roles'),
            'providers' => $user->can('ai.manage') ? AiProvider::orderBy('display_name')->get() : collect(),
            'categoryLinks' => $user->can('categories.manage')
                ? Category::query()->orderBy('sort_order')->orderBy('id')->limit(5)->get(['id', 'default_name'])
                : collect(),
            'counts' => [
                'articles' => Article::query()->count(),
                'published' => Article::query()->where('status', ArticleStatus::Published)->count(),
                'drafts' => Article::query()->where('status', ArticleStatus::Draft)->count(),
                'categories' => Category::query()->count(),
                'pages' => Page::query()->where('status', PageStatus::Published)->count(),
            ],
            'recent' => $recent,
        ]);
    }

    private function publicViewUrl(Article $article, ?string $slug): ?string
    {
        if ($slug === null || $slug === '') {
            return null;
        }
        if ($article->status !== ArticleStatus::Published || $article->published_at === null || $article->published_at->isFuture()) {
            return null;
        }
        if ($article->verification_status !== VerificationStatus::Verified) {
            return null;
        }
        if ($article->story_expires_at !== null && $article->story_expires_at->lte(now())) {
            return null;
        }

        $name = $article->content_type === ArticleContentType::Blog ? 'blog.show' : 'news.show';

        return route($name, ['slug' => $slug]);
    }
}
