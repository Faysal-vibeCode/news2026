<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminWebsiteSettingsService;
use App\Services\LocaleResolverService;
use App\Services\SiteConfigurationService;
use App\Support\CmsContent;
use App\Support\PublicUrl;
use App\Support\WorkspaceSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class WorkspaceSeoController extends Controller
{
    public function show(Request $request, SiteConfigurationService $settings, AdminWebsiteSettingsService $media): View
    {
        $input = $request->validate([
            'mode' => ['sometimes', Rule::in(array_keys(WorkspaceSeo::MODES))],
            'profile' => ['nullable', 'integer', 'min:1'],
        ]);
        $mode = $input['mode'] ?? 'meta';
        $profiles = Setting::query()->where('key', 'like', 'seo.workspace.'.$mode.'.%')->where('is_public', true)
            ->where('is_sensitive', false)->latest('id');
        $record = isset($input['profile']) ? (clone $profiles)->findOrFail($input['profile']) : null;
        $profile = $record ? $settings->getOperationalSetting($record->key, $record->scope_key) : [];
        $banner = $profile['banner_media_id'] ?? null;

        return view('admin.settings.seo', [
            'mode' => $mode,
            'profile' => $profile,
            'record' => $record,
            'saved' => $profiles->paginate(12)->withQueryString(),
            'images' => $media->mediaChoices($banner),
        ]);
    }

    public function save(Request $request, LocaleResolverService $locales, SiteConfigurationService $settings): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(array_keys(WorkspaceSeo::MODES))],
            'url' => ['required', 'string', 'max:500'],
            'description' => CmsContent::plainRules(200, true),
            'og_image_media_id' => ['nullable', 'integer', 'min:1', 'exists:media,id'],
            'code' => ['nullable', 'string', 'max:2000'],
        ]);

        $url = $data['url'];
        $parts = parse_url($url);
        $path = $parts ? WorkspaceSeo::path($parts['path'] ?? '/') : null;
        if ($path === null || isset($parts['fragment']) || (! str_starts_with($url, '/') && ! PublicUrl::sameOrigin($url))
            || isset($parts['host']) && str_starts_with($url, '/')) {
            throw ValidationException::withMessages(['url' => 'Enter a public news site URL or path.']);
        }
        $query = $parts['query'] ?? null;
        $locale = $locales->resolve()['code'];
        if ($query !== null) {
            if (! preg_match('/\Alocale=([A-Za-z0-9-]{2,16})\z/', $query, $matches) || ! $locales->isActiveLocale($matches[1])) {
                throw ValidationException::withMessages(['url' => 'The URL may include an active language only, for example ?locale=bn.']);
            }
            $locale = $locales->resolve($matches[1])['code'];
        }
        $schema = WorkspaceSeo::code($data['code'] ?? null);
        if ($schema === null) {
            throw ValidationException::withMessages(['code' => 'Use WebPage JSON-LD with @context, @type and name.']);
        }

        $banner = isset($data['og_image_media_id']) ? (int) $data['og_image_media_id'] : null;
        $profile = [
            'url' => $path.'?locale='.rawurlencode($locale),
            'description' => $data['description'],
            'banner_media_id' => $banner,
            'schema' => $schema,
        ];
        $record = DB::transaction(function () use ($data, $path, $banner, $locale, $profile, $request, $settings) {
            CmsContent::checkMedia($banner);

            return $settings->upsertSetting(WorkspaceSeo::key($data['mode'], $path), $profile, [
                'locale' => $locale, 'group' => 'seo', 'value_type' => 'json', 'is_public' => true,
            ], $request->user()->id);
        });

        return to_route('admin.settings.seo', ['mode' => $data['mode'], 'profile' => $record->id])->with('status', 'SEO profile saved.');
    }
}
