<?php

namespace App\Services\Advertising;

use App\Models\AdConfiguration;
use App\Support\PublicMediaPresenter;
use Illuminate\Http\Request;

final class AdDelivery
{
    public const COOKIE = 'advertising_preference';

    public function __construct(private AdSettings $settings, private AdRegistry $registry, private AdSenseServing $serving) {}

    public function forRequest(Request $request): array
    {
        if (! $request->attributes->has('advertising.units')) {
            $request->attributes->set('advertising.units', $this->candidates($request));
        }

        return $request->attributes->get('advertising.units');
    }

    private function candidates(Request $request): array
    {
        $settings = $request->attributes->get('advertising.settings', AdSettings::DEFAULTS);
        $context = $request->attributes->get('advertising.context');
        $choice = $request->cookie(self::COOKIE);
        if (! is_array($context) || $settings['master'] !== true || ! $this->validChoice($choice, 'allow')) {
            return [];
        }
        $providers = [];
        if ($settings['direct'] === true && $this->settings->permitted('direct_serving')) {
            $providers[] = 'direct';
        }
        $publisher = $this->settings->publisher($settings);
        $isolated = $this->settings->isolated();
        $google = $settings['adsense'] === true && $publisher !== null
            && ($isolated || $this->serving->allowed($request, $publisher));
        if ($google) {
            $providers[] = 'adsense';
        }
        if ($providers === []) {
            return [];
        }

        $route = $request->route()->getName();
        $locale = app()->getLocale();
        $now = now();
        $placements = $this->settings->placements()->where('is_active', true)->pluck('placement_key', 'id');
        $branches = [];
        foreach ($placements as $id => $key) {
            if ($key === 'in_content_banner' && ! isset($context['inline'])) {
                continue;
            }
            $eligibleProviders = $isolated || in_array($key, config('advertising.adsense_placements', []), true)
                ? $providers : array_diff($providers, ['adsense']);
            if ($eligibleProviders === []) {
                continue;
            }
            $query = AdConfiguration::where('ad_placement_id', $id)->where('is_active', true)
                ->whereNull('archived_at')->whereNotNull('name')->whereIn('provider_key', $eligibleProviders)
                ->whereNull('frequency_cap_minutes')
                ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->whereJsonContains('safe_config_json->pages', $route)
                ->where(fn ($query) => $query->whereNull('safe_config_json->locale')->orWhere('safe_config_json->locale', $locale))
                ->where(function ($query) use ($context): void {
                    $query->whereNull('safe_config_json->category_id');
                    if (isset($context['category'])) {
                        $query->orWhere('safe_config_json->category_id', (int) $context['category']);
                    }
                });
            $devices = str_ends_with($key, '_sidebar_banner') ? ['desktop'] : AdRegistry::DEVICES;
            foreach ($devices as $device) {
                $branches[] = (clone $query)->select('ad_configurations.*')->selectRaw('? as eligible_device', [$device])
                    ->whereIn('device_visibility', ['all', $device])->orderByDesc('priority')->orderBy('id')->limit(12)->toBase();
            }
        }
        if ($branches === []) {
            return [];
        }

        // Keep each device shortlist bounded while sharing the database round trip and creative preload.
        $shortlist = array_shift($branches);
        foreach ($branches as $branch) {
            $shortlist->unionAll($branch);
        }
        $candidates = AdConfiguration::query()->fromSub($shortlist, 'ad_configurations')->with('creative')
            ->orderByDesc('priority')->orderBy('id')->get();
        $units = [];
        $views = [];
        foreach ($candidates as $candidate) {
            $key = $placements[$candidate->ad_placement_id];
            $device = $candidate->eligible_device;
            if (isset($units[$key][$device])) {
                continue;
            }
            if (! array_key_exists($candidate->id, $views)) {
                $views[$candidate->id] = $this->viewData($candidate, $settings, $request, $isolated);
            }
            if ($views[$candidate->id] !== null) {
                $units[$key][$device] = $views[$candidate->id];
            }
        }

        return $units;
    }

    public function preferencesAvailable(Request $request): bool
    {
        $settings = $request->attributes->get('advertising.settings', AdSettings::DEFAULTS);

        return $settings['master'] === true && (
            ($settings['direct'] === true && $this->settings->permitted('direct_serving'))
            || ($settings['adsense'] === true && ($this->settings->isolated() || $this->serving->configured($request)))
        );
    }

    public function validChoice(?string $cookie, string $choice): bool
    {
        if (! is_string($cookie) || ! preg_match('/\A(allow|deny)\.([0-9]{1,12})\z/', $cookie, $match)) {
            return false;
        }

        return $match[1] === $choice && (int) $match[2] > now()->getTimestamp();
    }

    private function viewData(AdConfiguration $candidate, array $settings, Request $request, bool $isolated): ?array
    {
        $config = $candidate->safe_config_json ?? [];
        if ($candidate->provider_key === 'adsense') {
            $publisher = $this->settings->publisher($settings);
            if ($publisher === null || $publisher !== ($config['publisher'] ?? null)
                || ! preg_match(AdRegistry::UNIT_PATTERN, (string) $candidate->slot_identifier)) {
                return null;
            }

            $unit = ['id' => $candidate->id, 'end' => $candidate->ends_at?->getTimestamp(), 'fixture' => $isolated];
            if ($isolated && ! config('advertising.adsense_loader_fixture')) {
                return $unit;
            }
            if (! $this->serving->preparePolicy($request)) {
                return null;
            }
            if ($isolated) {
                $request->attributes->set('advertising.adsense_consent_fixture', true);
            }

            return $unit + [
                'google' => true, 'publisher' => $publisher, 'unit' => $candidate->slot_identifier,
                'script' => $isolated ? '/__adsense_fixture.js' : $this->registry->googleScript($publisher),
            ];
        }
        $media = $candidate->creative;
        if (! $this->registry->eligibleCreative($media) || ! $this->registry->safeDestination($config['destination'] ?? null)
            || ! is_string($config['sponsor'] ?? null) || $config['sponsor'] === '') {
            return null;
        }
        if (! $this->settings->isolated()) {
            // Production sponsorship requires an authorized delivery origin and public managed variants.
            if (! config('media.verification_enabled') || empty($media->variants_json['files'])
                || $media->disk !== config('media.public_disk')) {
                return null;
            }
        }
        $url = PublicMediaPresenter::publicUrl($media);
        if ($url === null) {
            return null;
        }

        return [
            'fixture' => false, 'id' => $candidate->id, 'url' => $url, 'destination' => $config['destination'],
            'sponsor' => $config['sponsor'], 'alt' => $media->alt_text, 'width' => $media->width, 'height' => $media->height,
            'end' => $candidate->ends_at?->getTimestamp(),
        ];
    }
}
