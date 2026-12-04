<?php

namespace App\Services\Social;

use App\Exceptions\DomainConflictException;
use App\Models\PublicationEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SocialConfiguration
{
    private const KEY = 'social.distribution';

    private function defaults(): array
    {
        return [
            'version' => 0, 'enabled' => false, 'platforms' => [], 'categories' => [], 'locales' => [],
            'delay_minutes' => 0, 'daily_limit' => 0, 'account_daily_limit' => 0, 'max_concurrent' => 0,
            'window_start' => null, 'window_end' => null, 'timezone' => 'UTC',
            'start_event_id' => 0, 'actor_id' => null,
        ];
    }

    public function current(bool $lock = false): array
    {
        $row = Setting::query()->where('key', self::KEY)->where('scope_key', 'global')->when($lock, fn ($query) => $query->lockForUpdate())->first();

        return $row ? array_replace($this->defaults(), json_decode($row->value, true, 16, JSON_THROW_ON_ERROR)) : $this->defaults();
    }

    public function save(array $data, User $actor): void
    {
        $access = Gate::forUser($actor);
        $access->authorize('social.manage');
        $access->authorize('articles.publish');
        DB::transaction(function () use ($data, $actor): void {
            Setting::insertOrIgnore(['key' => self::KEY, 'scope_key' => 'global', 'group' => 'social', 'value_type' => 'json', 'value' => json_encode($this->defaults(), JSON_THROW_ON_ERROR), 'is_public' => false, 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()]);
            $row = Setting::where('key', self::KEY)->where('scope_key', 'global')->lockForUpdate()->firstOrFail();
            $before = $this->current(true);
            if ($before['version'] !== (int) $data['version']) {
                throw new DomainConflictException('Social settings changed. Reload the settings.');
            }
            $settings = array_replace($before, array_intersect_key($data, $this->defaults()));
            $settings['enabled'] = (bool) $data['enabled'];
            foreach (['delay_minutes', 'daily_limit', 'account_daily_limit', 'max_concurrent'] as $field) {
                $settings[$field] = (int) $settings[$field];
            }
            $settings['categories'] = array_map('intval', $settings['categories']);
            if ($settings['enabled'] && (! $settings['daily_limit'] || ! $settings['account_daily_limit'] || ! $settings['max_concurrent'] || ! $settings['platforms'] || ! $settings['categories'] || ! $settings['locales'])) {
                throw new SocialFailure('social_scope_and_limits_required');
            }
            if ($settings['enabled'] && (! $before['enabled'] || array_diff($settings['platforms'], $before['platforms']) || array_diff($settings['categories'], $before['categories']) || array_diff($settings['locales'], $before['locales']))) {
                $settings['start_event_id'] = (int) PublicationEvent::max('id');
            }
            $settings['actor_id'] = $actor->id;
            $settings['version'] = $before['version'] + 1;
            $row->update(['value' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_by' => $actor->id]);
            app(AuditLogService::class)->record('social.settings_changed', 'setting', $row->id, ['enabled' => $settings['enabled'], 'version' => $settings['version']], $actor->id);
        }, 3);
    }

    public function active(array $settings): bool
    {
        $actor = $settings['enabled'] ? User::find($settings['actor_id']) : null;

        return $actor !== null && $actor->can('social.manage') && $actor->can('articles.publish');
    }
}
