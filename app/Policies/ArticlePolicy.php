<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;

/**
 * Authorization policy guarding article creation, editing, publication, and protected deletion.
 */
class ArticlePolicy
{
    public function before(User $actor): ?bool
    {
        return $actor->isActive() ? null : false;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyPermission(['articles.manage', 'articles.publish']);
    }

    public function view(User $actor, Article $article): bool
    {
        return $actor->hasAnyPermission(['articles.manage', 'articles.publish']);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission('articles.manage');
    }

    public function update(User $actor, Article $article): bool
    {
        if ($article->status === ArticleStatus::Published) {
            return $actor->hasPermission('articles.manage') && $actor->hasPermission('articles.publish');
        }

        return $actor->hasPermission('articles.manage');
    }

    public function publish(User $actor, Article $article): bool
    {
        return $actor->hasPermission('articles.publish');
    }

    public function delete(User $actor, Article $article): bool
    {
        return $article->status !== ArticleStatus::Published && $article->published_at === null
            && $actor->hasPermission('articles.publish');
    }
}
