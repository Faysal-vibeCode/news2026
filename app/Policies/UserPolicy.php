<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization policy for administrative user management and privilege boundaries.
 */
class UserPolicy
{
    public function before(User $actor): ?bool
    {
        return $actor->isActive() ? null : false;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('settings.manage');
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->getKey() === $target->getKey()) {
            return $actor->canAccessAdmin();
        }

        return $actor->hasPermission('settings.manage');
    }

    public function updateProfile(User $actor, User $target): bool
    {
        if ($actor->getKey() === $target->getKey()) {
            return $actor->canAccessAdmin();
        }

        return $actor->hasRole('owner') && $actor->hasPermission('settings.manage');
    }

    public function assignRoles(User $actor, User $target): bool
    {
        return $actor->hasRole('owner') && $actor->hasPermission('settings.manage');
    }

    public function changeStatus(User $actor, User $target): bool
    {
        return $actor->hasRole('owner') && $actor->hasPermission('settings.manage');
    }
}
