<?php

namespace App\Support;

use App\Exceptions\DomainConflictException;
use App\Models\Locale;
use App\Models\Media;
use App\Services\MediaObjectStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CmsContent
{
    public static function utcDate(?string $value): ?string
    {
        return $value === null || $value === '' ? null : Carbon::parse($value, 'UTC')->utc()->toDateTimeString();
    }

    public static function hasText(?string $html): bool
    {
        return preg_match('/[\p{L}\p{N}]/u', html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === 1;
    }

    public static function dateInput(mixed $value): string
    {
        if (! is_string($value) || trim($value) === '') {
            return '';
        }
        try {
            return Carbon::parse($value, 'UTC')->format('Y-m-d\TH:i');
        } catch (\Throwable) {
            return '';
        }
    }

    public static function localeRule(): mixed
    {
        return Rule::exists('locales', 'code')->where('is_active', true);
    }

    public static function slugRules(): array
    {
        return ['required', 'string', 'max:180', 'regex:/^[\p{L}\p{N}][\p{L}\p{M}\p{N}]*(?:-[\p{L}\p{N}][\p{L}\p{M}\p{N}]*)*$/u'];
    }

    public static function checkVersion(Model $model, mixed $expected): void
    {
        if ((int) $model->current_revision_id !== (int) $expected) {
            throw new DomainConflictException('This content changed in another session. Reload before saving.');
        }
    }

    public static function checkMedia(?int $id, bool $required = false, bool $allowPrivate = false): void
    {
        $media = $id ? Media::query()->when(DB::transactionLevel() > 0, fn ($q) => $q->lockForUpdate())->find($id) : null;
        if ($media && ($media->processing_status ?? 'ready') !== 'ready') {
            throw ValidationException::withMessages(['featured_media_id' => 'This image is being deleted or is unavailable. Select another image.']);
        }
        if ($allowPrivate && $media && $media->visibility->value === 'private' && Gate::allows('media.manage') && is_array($media->variants_json) && ! empty($media->variants_json['files'])) {
            return;
        }
        if (! $allowPrivate && $media && is_array($media->variants_json) && ! empty($media->variants_json['files'])) {
            $manifest = $media->variants_json;
            $file = collect($manifest['files'])->first(fn ($file) => $file['width'] === $manifest['width'] && $file['format'] === $manifest['fallback']);
            try {
                $exists = $file && app(MediaObjectStorage::class)->safeKey($file['key']) && Storage::disk($file['disk'])->exists($file['key']);
            } catch (\Throwable) {
                $exists = false;
            }
            if (! $exists) {
                throw ValidationException::withMessages(['featured_media_id' => 'The selected image object is missing or storage is unavailable.']);
            }
        }
        if (($required && ! $media) || ($id && (! $media || ! PublicMediaPresenter::publicUrl($media) || ! trim((string) $media->alt_text)))) {
            throw ValidationException::withMessages(['featured_media_id' => 'Select an existing public, rights-cleared image with alternative text.']);
        }
    }

    public static function canonicalRules(): array
    {
        return ['nullable', 'string', 'max:500', 'url:http,https', function ($attribute, $value, $fail): void {
            $url = parse_url($value);
            $trusted = parse_url((string) config('app.url'));
            if (! is_array($url) || isset($url['user']) || isset($url['pass']) || isset($url['fragment']) || isset($url['query'])
                || strcasecmp($url['host'] ?? '', $trusted['host'] ?? '') !== 0
                || ($url['port'] ?? null) !== ($trusted['port'] ?? null)) {
                $fail('Use a canonical URL on the configured website origin without query or fragment.');
            }
        }];
    }

    public static function locales(): mixed
    {
        return Locale::where('is_active', true)->orderByDesc('is_default')->orderBy('sort_order')->get();
    }

    public static function plainRules(int $max, bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:'.$max, 'not_regex:/[<>]/'];
    }
}
