<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Contracts\View\View;

/**
 * Read-only authorization overview gated by settings.manage prior to Phase 07/08 RBAC UI.
 */
class AccessOverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.security.permissions', [
            'roles' => Role::query()->with('permissions:id,key,group')->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('key')->get(),
        ]);
    }
}
