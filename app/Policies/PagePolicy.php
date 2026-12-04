<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Authorization policy guarding editable public/legal page operations.
 */
class PagePolicy
{
    public function before(User $actor): ?bool
    {
        return $actor->isActive() ? null : false;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('pages.manage');
    }

    public function view(User $actor, Page $page): bool
    {
        return $actor->hasPermission('pages.manage');
    }

    public function update(User $actor, Page $page): bool
    {
        return $actor->hasPermission('pages.manage');
    }

    public function publish(User $actor, Page $page): bool
    {
        return $actor->hasPermission('pages.manage');
    }

    public function delete(User $actor, Page $page): bool
    {
        return ! $page->is_system_mandatory && $actor->hasPermission('pages.manage');
    }
}
