<?php

namespace App\Http\Requests\Admin\Settings;

use App\Services\AdminWebsiteSettingsService;
use App\Support\CmsContent;
use App\Support\PublicSocialProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveNavigationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('admin.settings.footer.follow-us.*', 'admin.social.urls.*')) {
            $this->merge(['menu_group' => 'social', 'destination_type' => 'external']);
        }
        $sort = $this->input('sort_order');
        $this->merge([
            'label' => is_string($this->input('label')) ? trim($this->input('label')) : $this->input('label'),
            'is_enabled' => $this->boolean('is_enabled'),
            'open_in_new_tab' => $this->boolean('open_in_new_tab'),
            'sort_order' => $sort === null || $sort === '' ? 0 : $sort,
            'route_key' => $this->input('route_key') === '' ? null : $this->input('route_key'),
            'category_slug' => $this->input('category_slug') === '' ? null : $this->input('category_slug'),
            'external_url' => is_string($this->input('external_url')) ? trim($this->input('external_url')) : $this->input('external_url'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'platform' => [$this->routeIs('admin.settings.footer.follow-us.*', 'admin.social.urls.*') ? 'required' : 'nullable', Rule::in(array_keys(PublicSocialProfile::PLATFORMS)), function ($attribute, $value, $fail): void {
                $url = $this->input('external_url');
                if (! is_string($url) || PublicSocialProfile::platform($url) !== $value) {
                    $fail('Choose the icon matching the public profile URL.');
                }
            }],
            'label' => ['required', 'string', 'max:80', 'not_regex:/[<>]/'],
            'menu_group' => ['required', Rule::in(AdminWebsiteSettingsService::MENU_GROUPS)],
            'locale' => ['required', 'string', Rule::exists('locales', 'code')->where(fn ($query) => $query->where('is_active', true))],
            'destination_type' => ['required', Rule::in(['route', 'category', 'external'])],
            'route_key' => ['nullable', 'required_if:destination_type,route', 'string', 'max:100'],
            'category_slug' => ['bail', 'nullable', 'required_if:destination_type,category', 'string', function ($attribute, $value, $fail): void {
                if (! CmsContent::isValidSlug($value)) {
                    $fail('Select a valid category.');
                }
            }],
            'external_url' => ['nullable', 'required_if:destination_type,external', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_enabled' => ['required', 'boolean'],
            'open_in_new_tab' => ['required', 'boolean'],
        ];
    }
}
