<?php

namespace App\Services;

use App\Models\Locale;
use Illuminate\Support\Collection;

/**
 * Resolves active global country/language locales from database with safe config fallback.
 */
class LocaleResolverService
{
    public const ACTIVE_LOCALES_ATTRIBUTE = 'active_public_locales';

    /**
     * Return all active locales ordered by sort_order.
     *
     * @return Collection<int, Locale>
     */
    public function activeLocales(): Collection
    {
        $snapshot = app('request')->attributes->get(self::ACTIVE_LOCALES_ATTRIBUTE);
        if ($snapshot instanceof Collection) {
            return $snapshot;
        }

        return Locale::query()
            ->active()
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'native_name', 'script', 'direction', 'is_default', 'sort_order']);
    }

    /**
     * Resolve an active locale code from candidate input or fallback to default locale.
     *
     * @return array{code: string, name: string, native_name: string, direction: string, is_default: bool}
     */
    public function resolve(?string $requestedLocale = null, ?Collection $locales = null): array
    {
        $locales ??= $this->activeLocales();
        $default = $locales->firstWhere('is_default', true) ?? $locales->first();

        if ($requestedLocale !== null) {
            $match = $locales->first(fn (Locale $item): bool => strcasecmp($item->code, $requestedLocale) === 0);
            if ($match !== null) {
                return $this->formatLocale($match, $match->is($default));
            }
        }

        if ($default !== null) {
            return $this->formatLocale($default, true);
        }

        $fallbackCode = (string) config('app.locale', 'en');

        return [
            'code' => $fallbackCode,
            'name' => strtoupper($fallbackCode),
            'native_name' => strtoupper($fallbackCode),
            'direction' => 'ltr',
            'is_default' => true,
        ];
    }

    public function isActiveLocale(string $code): bool
    {
        return Locale::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @return array{code: string, name: string, native_name: string, direction: string, is_default: bool}
     */
    private function formatLocale(Locale $locale, bool $isDefault): array
    {
        return [
            'code' => $locale->code,
            'name' => $locale->name,
            'native_name' => $locale->native_name,
            'direction' => $locale->direction,
            'is_default' => $isDefault,
        ];
    }
}
