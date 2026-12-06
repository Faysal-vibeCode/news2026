<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Locale;
use App\Services\AuditLogService;
use App\Services\SiteConfigurationService;
use App\Support\WorkspaceIcon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class WorkspaceSettingsController extends Controller
{
    public function language(): View
    {
        return view('admin.settings.language', ['locales' => Locale::active()->get()]);
    }

    public function updateLanguage(Request $request, AuditLogService $audit, SiteConfigurationService $settings): RedirectResponse
    {
        $code = $request->validate(['locale' => ['required', 'string', Rule::exists('locales', 'code')->where('is_active', true)]])['locale'];
        DB::transaction(function () use ($code, $audit, $settings, $request): void {
            $locales = Locale::query()->orderBy('id')->lockForUpdate()->get();
            $locale = $locales->firstWhere('code', $code);
            if (! $locale?->is_active) {
                throw ValidationException::withMessages(['locale' => 'Select an active language.']);
            }

            Locale::where('is_default', true)->whereKeyNot($locale->id)->update(['is_default' => false]);
            $locale->update(['is_default' => true]);
            $audit->record('locale.default.changed', 'locale', $locale->id, ['code' => $locale->code], $request->user()->id);
            $settings->invalidateAllPublicConfigCaches();
        });

        return to_route('admin.settings.language')->with('status', 'Global language saved.');
    }

    public function updateIcon(Request $request, SiteConfigurationService $settings): RedirectResponse
    {
        $data = $request->validate(['icon' => ['nullable', 'string', 'max:120']]);
        $value = $data['icon'] ?? null;
        $icon = WorkspaceIcon::parse($value);

        if ($value !== null && $icon === null) {
            throw ValidationException::withMessages(['icon' => 'Paste Font Awesome Free classes or a single icon element.']);
        }

        $settings->upsertSetting('admin.workspace_icon', $icon ?? '', ['group' => 'content'], $request->user()->id);

        return to_route('admin.settings.logo')->with('status', 'Dashboard icon saved.');
    }
}
