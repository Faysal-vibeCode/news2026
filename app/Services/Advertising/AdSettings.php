<?php

namespace App\Services\Advertising;

use App\Models\AdPlacement;
use App\Models\Setting;

final class AdSettings
{
    public const KEY = 'advertising.controls';

    public const DEFAULTS = [
        'master' => false,
        'direct' => false,
        'adsense' => false,
        'catalog_approved' => false,
        'publisher' => null,
        'seller_authorized' => false,
        'verification_authorized' => false,
        'version' => 0,
    ];

    public function read(): array
    {
        $value = Setting::where('key', self::KEY)->where('scope_key', 'global')->value('value');

        return $this->decode($value);
    }

    public function decode(?string $value): array
    {
        $decoded = json_decode($value ?? '', true);

        return (is_array($decoded) ? array_intersect_key($decoded, self::DEFAULTS) : []) + self::DEFAULTS;
    }

    public function placements()
    {
        return AdPlacement::whereIn('placement_key', array_keys(AdRegistry::PLACEMENTS))->orderBy('id');
    }

    public function isolated(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('advertising.isolated') === true
            && config('database.connections.'.config('database.default').'.database') === 'news_app_test';
    }

    public function permitted(string $capability): bool
    {
        return $this->isolated() || (! app()->environment('testing') && config('advertising.'.$capability) === true);
    }

    public function publisher(array $settings): ?string
    {
        $publisher = $settings['publisher'];

        return is_string($publisher) && preg_match(AdRegistry::PUBLISHER_PATTERN, $publisher) ? $publisher : null;
    }
}
