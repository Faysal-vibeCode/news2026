<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

/**
 * Authorization policy guarding system configuration settings.
 */
class SettingPolicy
{
    public function before(User $actor): ?bool
    {
        return $actor->isActive() ? null : false;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('settings.manage');
    }

    public function view(User $actor, Setting $setting): bool
    {
        return $actor->hasPermission('settings.manage');
    }

    public function update(User $actor, Setting $setting): bool
    {
        return $actor->hasPermission('settings.manage');
    }
}
