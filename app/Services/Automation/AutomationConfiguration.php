<?php

namespace App\Services\Automation;

use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\AutomationRun;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AutomationConfiguration
{
    public const KEY = 'automation.control';

    public function defaults(): array
    {
        return ['version' => 0, 'enabled' => false, 'mode' => 'draft_only', 'review_policy' => 'human_only', 'secondary_provider_id' => null, 'daily_time' => '09:00', 'timezone' => 'Asia/Dhaka', 'category_ids' => [], 'locales' => [], 'source_ids' => [], 'provider_id' => null, 'topic' => '', 'daily_limit' => 3, 'max_concurrent' => 1, 'actor_id' => null];
    }

    public function row(bool $lock = false): ?Setting
    {
        return Setting::where('key', self::KEY)->where('scope_key', 'global')->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    public function current(bool $lock = false): array
    {
        $row = $this->row($lock);

        return $row ? array_replace($this->defaults(), json_decode($row->value, true, 20, JSON_THROW_ON_ERROR)) : $this->defaults();
    }

    public function fingerprint(array $settings): string
    {
        unset($settings['version'], $settings['enabled']);

        return hash('sha256', json_encode($settings, JSON_THROW_ON_ERROR));
    }

    public function save(array $data, User $actor): array
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('settings.manage');
        if ($data['enabled']) {
            if ($data['mode'] === 'draft_only') {
                Gate::forUser($actor)->authorize('create', Article::class);
            } else {
                Gate::forUser($actor)->authorize('articles.publish');
            }
        }

        return DB::transaction(function () use ($data, $actor) {
            Setting::insertOrIgnore(['key' => self::KEY, 'scope_key' => 'global', 'group' => 'automation', 'value_type' => 'json', 'value' => json_encode($this->defaults(), JSON_THROW_ON_ERROR), 'is_public' => false, 'is_sensitive' => false, 'created_at' => now(), 'updated_at' => now()]);
            $row = $this->row(true);
            $current = json_decode($row->value, true, 20, JSON_THROW_ON_ERROR);
            if ((int) $data['version'] !== $current['version']) {
                throw new DomainConflictException('Automation configuration changed. Reload before saving.');
            }
            $settings = array_replace($this->defaults(), array_intersect_key($data, $this->defaults()));
            $settings['secondary_provider_id'] = empty($data['secondary_provider_id']) ? null : (int) $data['secondary_provider_id'];
            if ($settings['review_policy'] === 'primary_secondary') {
                $first = AiProvider::find($data['provider_id'] ?? 0);
                $second = AiProvider::find($settings['secondary_provider_id']);
                if (! $first || ! $second || $first->provider_key === $second->provider_key) {
                    throw ValidationException::withMessages(['secondary_provider_id' => 'Select a different approved provider for secondary assessment.']);
                }
            }
            foreach (['category_ids', 'source_ids'] as $key) {
                $settings[$key] = array_values(array_unique(array_map('intval', $data[$key] ?? [])));
                sort($settings[$key]);
            }
            $settings['locales'] = array_values(array_unique($data['locales'] ?? []));
            sort($settings['locales']);
            $settings['enabled'] = (bool) $data['enabled'];
            $settings['provider_id'] = empty($data['provider_id']) ? null : (int) $data['provider_id'];
            $settings['daily_limit'] = (int) $data['daily_limit'];
            $settings['max_concurrent'] = (int) $data['max_concurrent'];
            $settings['actor_id'] = $actor->id;
            $settings['version'] = $current['version'] + 1;
            $row->update(['value' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_by' => $actor->id]);
            app(AuditLogService::class)->record('automation.configured', 'setting', $row->id, ['enabled' => $settings['enabled'], 'mode' => $settings['mode'], 'version' => $settings['version']], $actor->id);

            return $settings;
        });
    }

    public function publicationAllowed(): bool
    {
        return app()->environment(['testing', 'local']) && DB::connection()->getDatabaseName() === 'news_app_test' && config('automation.allow_test_publication') === true;
    }

    public function stop(int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('ai.manage');
        Gate::forUser($actor)->authorize('settings.manage');
        DB::transaction(function () use ($version, $actor): void {
            $row = $this->row(true);
            $settings = $this->current();
            if (! $row || $settings['version'] !== $version) {
                throw new DomainConflictException('Reload the current automation control before stopping.');
            }
            $settings['enabled'] = false;
            $settings['version']++;
            $row->update(['value' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_by' => $actor->id]);
            foreach (AutomationRun::whereIn('state', AutomationService::RUNNABLE)->lockForUpdate()->get() as $run) {
                $history = $run->history_json;
                $history[] = ['state' => 'paused', 'at' => now()->utc()->toAtomString(), 'reason' => 'MASTER OFF'];
                $run->update(['resume_state' => $run->state, 'state' => 'paused', 'error_category' => 'MASTER OFF — IN-FLIGHT REQUESTS MAY COMPLETE', 'history_json' => array_slice($history, -100), 'lock_version' => $run->lock_version + 1]);
            }
            app(AuditLogService::class)->record('automation.master_off', 'setting', $row->id, ['enabled' => false], $actor->id);
        });
    }
}
