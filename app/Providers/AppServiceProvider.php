<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\PagePolicy;
use App\Policies\SettingPolicy;
use App\Policies\UserPolicy;
use App\Services\R2FilesystemFactory;
use App\Services\SiteConfigurationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Registers rate limiters, password policies, and RBAC gates/policies.
 */
class AppServiceProvider extends ServiceProvider
{
    private const DIRECT_PERMISSIONS = [
        'articles.manage',
        'articles.publish',
        'pages.manage',
        'media.manage',
        'ai.manage',
        'social.manage',
        'ads.manage',
        'settings.manage',
    ];

    public function register(): void
    {
        // Native Laravel auto-wiring resolves application services cleanly.
    }

    public function boot(): void
    {
        Storage::extend('r2', fn ($app, array $config) => $app->make(R2FilesystemFactory::class)->make($config));
        AuthenticateSession::redirectUsing(static fn (Request $request): string => route('admin.login'));

        Password::defaults(function (): Password {
            return Password::min(12)
                ->letters()
                ->mixedCase()
                ->numbers();
        });

        RateLimiter::for('api-public', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip() ?: 'unknown');
        });

        RateLimiter::for('search', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip() ?: 'unknown');
        });

        RateLimiter::for('admin-login', function (Request $request): Limit {
            $ipMax = max(1, (int) config('auth.admin_login.ip_max_attempts', 20));
            $decay = max(10, (int) config('auth.admin_login.decay_seconds', 60));

            return Limit::perSecond($ipMax, $decay)->by('ip:'.hash('sha256', (string) ($request->ip() ?: 'unknown')));
        });

        RateLimiter::for('admin-sensitive', function (Request $request): Limit {
            $key = ($request->user()?->getAuthIdentifier() ?: 'guest').'|'.($request->ip() ?: 'unknown');

            return Limit::perMinute(10)->by(hash('sha256', $key));
        });

        RateLimiter::for('cms-writes', function (Request $request): Limit {
            return Limit::perMinute(30)->by('cms:'.($request->user()?->id ?? 'guest').'|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));
            $ip = (string) ($request->ip() ?: 'unknown');

            return Limit::perMinute(3)->by(hash('sha256', $email.'|'.$ip));
        });

        RateLimiter::for('password-reset-submit', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));
            $ip = (string) ($request->ip() ?: 'unknown');

            return Limit::perMinute(10)->by(hash('sha256', $email.'|'.$ip));
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);

        // Deny inactive users globally before evaluating any gate or policy.
        Gate::before(static function (User $user): ?bool {
            return $user->isActive() ? null : false;
        });

        Gate::define('access-admin', static fn (User $user): bool => $user->canAccessAdmin());
        Gate::define('admin.dashboard', static fn (User $user): bool => $user->canAccessAdmin());

        foreach (self::DIRECT_PERMISSIONS as $permissionKey) {
            Gate::define($permissionKey, static fn (User $user): bool => $user->hasPermission($permissionKey));
        }

        // Traceability Gates mapping Section 15 functional domains to approved DB permission keys.
        Gate::define('categories.manage', static fn (User $user): bool => $user->hasPermission('articles.manage'));
        Gate::define('articles.verify', static fn (User $user): bool => $user->hasPermission('articles.manage'));
        Gate::define('legal.manage', static fn (User $user): bool => $user->hasPermission('pages.manage'));
        Gate::define('seo.manage', static fn (User $user): bool => $user->hasPermission('settings.manage'));
        Gate::define('users.manage', static fn (User $user): bool => $user->hasRole('owner') && $user->hasPermission('settings.manage'));

        $invalidateNavigation = static function (NavigationItem $item): void {
            $site = app(SiteConfigurationService::class);
            $site->invalidatePublicConfigCache((string) $item->locale);
            $previous = $item->getRawOriginal('locale');
            if (is_string($previous) && $previous !== $item->locale) {
                $site->invalidatePublicConfigCache($previous);
            }
        };

        NavigationItem::saved($invalidateNavigation);
        NavigationItem::deleted($invalidateNavigation);
        Locale::saved(static fn () => app(SiteConfigurationService::class)->invalidateAllPublicConfigCaches());
        Locale::deleted(static fn () => app(SiteConfigurationService::class)->invalidateAllPublicConfigCaches());
    }
}
