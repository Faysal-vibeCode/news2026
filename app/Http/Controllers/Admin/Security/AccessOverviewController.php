<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Models\Locale;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only authorization, language and owner account overview.
 */
class AccessOverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.security.permissions', [
            'roles' => Role::query()->with('permissions:id,key,group')->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('key')->get(),
            'accounts' => Gate::allows('users.manage')
                ? User::query()->with('roles:id,name')->orderBy('id')->paginate(20, ['id', 'name', 'status'], 'accounts_page')
                : null,
            'locales' => Locale::query()->orderBy('sort_order')->orderBy('code')->get(['code', 'native_name', 'is_active', 'is_default']),
        ]);
    }
}
