<?php

use App\Http\Controllers\Admin\AdSenseReportingController;
use App\Http\Controllers\Admin\AdvertisingController;
use App\Http\Controllers\Admin\AiEngineController;
use App\Http\Controllers\Admin\ArticleCmsController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\PasswordRecoveryController;
use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\CategoryCmsController;
use App\Http\Controllers\Admin\ClaudeOAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EditorialValidationController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NewsEditorController;
use App\Http\Controllers\Admin\PageCmsController;
use App\Http\Controllers\Admin\ResearchController;
use App\Http\Controllers\Admin\Security\AccessOverviewController;
use App\Http\Controllers\Admin\Security\PasswordController;
use App\Http\Controllers\Admin\SocialController;
use App\Http\Controllers\Admin\WebsiteSettingsController;
use App\Http\Controllers\Admin\WorkspaceSeoController;
use App\Http\Controllers\Admin\WorkspaceSettingsController;
use App\Services\ArticleCmsService;
use App\Services\Social\SocialRegistry;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administrative Routes
|--------------------------------------------------------------------------
|
| Protects /admin/* with session auth, active-account verification, session
| password-pinning, CSRF protection, and no-store cache headers. Phase 07
| registers website settings. Phase 08 adds the news/blog/category/page CMS.
| Phase 09 adds managed media. Later phases add AI, social and advertising.
|
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware('no.cache')
    ->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('/login', [LoginController::class, 'show'])->name('login');
            Route::post('/login', [LoginController::class, 'store'])
                ->middleware('throttle:admin-login')
                ->name('login.store');

            Route::middleware('admin.recovery')->group(function (): void {
                Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestForm'])
                    ->name('password.request');
                Route::post('/forgot-password', [PasswordRecoveryController::class, 'sendResetLink'])
                    ->middleware('throttle:password-reset')
                    ->name('password.email');
                Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])
                    ->name('password.reset');
                Route::post('/reset-password', [PasswordRecoveryController::class, 'resetPassword'])
                    ->middleware('throttle:password-reset-submit')
                    ->name('password.store');
            });
        });

        Route::post('/logout', [LoginController::class, 'destroy'])
            ->middleware('auth')
            ->name('logout');

        Route::middleware(['auth', 'authenticate.session', 'admin.active'])->group(function (): void {
            Route::prefix('ads/reporting')->name('ads.reporting.')->middleware('can:ads.manage')->controller(AdSenseReportingController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/authorize', 'authorize')->name('authorize');
                Route::get('/callback', 'callback')->middleware('throttle:admin-sensitive')->name('callback');
                Route::middleware('throttle:admin-sensitive')->group(function (): void {
                    Route::post('/connect', 'connect')->name('connect');
                    Route::post('/select', 'select')->name('select');
                    Route::post('/sync', 'sync')->name('sync');
                    Route::post('/disconnect', 'disconnect')->name('disconnect');
                });
            });
            Route::prefix('ads')->name('ads.')->middleware('can:ads.manage')->controller(AdvertisingController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'form')->name('create');
                Route::get('/controls', 'controls')->name('controls');
                Route::get('/reports', 'reports')->name('reports');
                Route::get('/review', 'reviewForm')->name('review');
                Route::get('/{ad}/edit', 'form')->whereNumber('ad')->name('edit');
                Route::get('/{ad}/preview', 'preview')->whereNumber('ad')->name('preview');
                Route::middleware('throttle:cms-writes')->group(function (): void {
                    Route::post('/', 'save')->name('store');
                    Route::put('/controls', 'saveControls')->name('controls.save');
                    Route::post('/review/{article}', 'review')->whereNumber('article')->name('review.save');
                    Route::put('/{ad}', 'save')->whereNumber('ad')->name('update');
                    Route::post('/{ad}/archive', 'archive')->whereNumber('ad')->name('archive');
                });
            });
            Route::prefix('automation')->name('automation.')->middleware('can:ai.manage')->group(function (): void {
                $controller = AutomationController::class;
                Route::get('/settings', [$controller, 'settings'])->name('settings');
                Route::put('/settings', [$controller, 'save'])->middleware(['can:settings.manage', 'throttle:admin-sensitive'])->name('settings.save');
                Route::post('/stop', [$controller, 'stop'])->middleware(['can:settings.manage', 'throttle:admin-sensitive'])->name('stop');
                Route::post('/start', [$controller, 'start'])->middleware('throttle:admin-sensitive')->name('start');
                Route::post('/tick', [$controller, 'tick'])->middleware('throttle:admin-sensitive')->name('tick');
                Route::get('/retention', [$controller, 'retention'])->middleware('can:settings.manage')->name('retention');
                Route::post('/retention/classify', [$controller, 'classify'])->middleware(['can:settings.manage', 'throttle:cms-writes'])->name('retention.classify');
                Route::post('/retention/{case}/hold', [$controller, 'hold'])->middleware(['can:settings.manage', 'throttle:cms-writes'])->name('retention.hold');
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/{automation}', [$controller, 'show'])->name('show');
                Route::post('/{automation}/{action}', [$controller, 'action'])->whereIn('action', ['advance', 'resume', 'cancel', 'reconcile'])->middleware('throttle:admin-sensitive')->name('action');
            });
            Route::prefix('social')->name('social.')->middleware('can:social.manage')->controller(SocialController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/settings', 'settings')->name('settings');
                Route::put('/settings', 'saveSettings')->middleware('throttle:admin-sensitive')->name('settings.save');
                $oauthPlatforms = app(SocialRegistry::class)->oauthPlatforms();
                Route::post('/connect/{provider}', 'connect')->whereIn('provider', $oauthPlatforms)->middleware('throttle:admin-sensitive')->name('connect');
                Route::get('/callback/{provider}', 'callback')->whereIn('provider', $oauthPlatforms)->middleware('throttle:admin-sensitive')->name('callback');
                Route::post('/confirm', 'confirm')->middleware('throttle:admin-sensitive')->name('confirm');
                Route::post('/telegram', 'telegram')->middleware('throttle:admin-sensitive')->name('telegram');
                Route::post('/accounts/{account}/{action}', 'accountAction')->whereIn('action', ['configure', 'verify', 'refresh', 'disconnect', 'revoke'])->middleware('throttle:admin-sensitive')->name('accounts.action');
                Route::get('/deliveries', 'deliveries')->name('deliveries');
                Route::get('/deliveries/{delivery}', 'delivery')->name('delivery');
                Route::post('/deliveries/{delivery}/{action}', 'deliveryAction')->whereIn('action', ['retry', 'cancel', 'reconcile'])->middleware('throttle:admin-sensitive')->name('delivery.action');
            });
            Route::prefix('research')->name('research.')->middleware('can:ai.manage')->group(function (): void {
                $controller = ResearchController::class;
                Route::get('/sources', [$controller, 'sources'])->name('sources');
                Route::get('/sources/create', [$controller, 'sourceForm'])->name('sources.create');
                Route::post('/sources', [$controller, 'sourceSave'])->middleware('throttle:cms-writes')->name('sources.store');
                Route::get('/sources/{source}/edit', [$controller, 'sourceForm'])->name('sources.edit');
                Route::put('/sources/{source}', [$controller, 'sourceSave'])->middleware('throttle:cms-writes')->name('sources.update');
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->middleware('throttle:admin-sensitive')->name('store');
                Route::get('/schedule', [$controller, 'schedule'])->middleware('can:viewAny,App\Models\Article')->name('schedule');
                Route::post('/schedule/{article}', [ArticleCmsController::class, 'action'])
                    ->defaults('action', 'schedule')->whereNumber('article')->middleware('throttle:admin-sensitive')->name('schedule.store');
                Route::get('/{research}', [$controller, 'show'])->name('show');
                Route::post('/{research}/claims', [$controller, 'claim'])->middleware('throttle:cms-writes')->name('claim');
                Route::post('/{research}/claims/{claim}/retire', [$controller, 'retire'])->middleware('throttle:cms-writes')->name('retire');
                Route::post('/{research}/cancel', [$controller, 'cancel'])->middleware('throttle:admin-sensitive')->name('cancel');
                Route::post('/{research}/review', [$controller, 'review'])->middleware('throttle:admin-sensitive')->name('review');
                Route::post('/{research}/draft', [$controller, 'draft'])->middleware('throttle:admin-sensitive')->name('draft');
                Route::post('/{research}/corrective/{operation}', [$controller, 'corrective'])->whereIn('operation', ['extract', 'adjudicate', 'additional', 'attach', 'context'])->middleware('throttle:admin-sensitive')->name('corrective');
            });
            Route::prefix('ai')->name('ai.')->middleware('can:ai.manage')->group(function (): void {
                Route::get('/providers', [AiEngineController::class, 'index'])->name('providers.index');
                Route::get('/providers/create', [AiEngineController::class, 'create'])->name('providers.create');
                Route::post('/providers/defaults', [AiEngineController::class, 'defaults'])->middleware('throttle:admin-sensitive')->name('providers.defaults');
                Route::post('/providers/quick-connect', [AiEngineController::class, 'quickConnect'])->middleware('throttle:admin-sensitive')->name('providers.quick-connect');
                Route::post('/providers', [AiEngineController::class, 'store'])->middleware('throttle:admin-sensitive')->name('providers.store');
                Route::get('/providers/{provider}/edit', [AiEngineController::class, 'edit'])->name('providers.edit');
                Route::post('/providers/{provider}/claude-link', [ClaudeOAuthController::class, 'authorizeConnection'])
                    ->middleware('throttle:admin-sensitive')->block(15, 15)->name('claude.link');
                Route::get('/connections/claude/callback', [ClaudeOAuthController::class, 'callback'])
                    ->middleware('throttle:admin-sensitive')->block(15, 15)->name('claude.callback');
                Route::put('/providers/{provider}', [AiEngineController::class, 'update'])->middleware('throttle:admin-sensitive')->name('providers.update');
                Route::post('/providers/{provider}/{action}', [AiEngineController::class, 'action'])->whereIn('action', ['test', 'connect', 'models', 'default', 'disconnect'])->middleware('throttle:admin-sensitive')->name('providers.action');
                Route::get('/runs/{run}', [AiEngineController::class, 'show'])->name('runs.show');
                Route::post('/runs/{run}/draft', [AiEngineController::class, 'saveDraft'])->middleware('throttle:admin-sensitive')->name('runs.draft');
                Route::post('/runs/{run}/cancel', [AiEngineController::class, 'cancel'])->middleware('throttle:admin-sensitive')->name('runs.cancel');
            });
            Route::middleware('can:media.manage')->group(function (): void {
                Route::prefix('editor-images')->name('media.')->controller(MediaController::class)->group(function (): void {
                    Route::get('/select', 'picker')->name('picker');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->middleware('throttle:cms-writes')->name('store');
                    Route::get('/storage', 'storage')->name('storage');
                    Route::post('/storage/verify', 'verify')->middleware('throttle:admin-sensitive')->name('verify');
                    Route::post('/reconcile', 'reconcile')->middleware('throttle:admin-sensitive')->name('reconcile');
                    Route::get('/{media}/edit', 'edit')->name('edit');
                    Route::match(['put', 'patch'], '/{media}', 'update')->middleware('throttle:cms-writes')->name('update');
                    Route::post('/{media}/replace', 'replace')->middleware('throttle:cms-writes')->name('replace');
                    Route::post('/{media}/actions/{action}', 'action')->whereIn('action', ['release', 'delete'])->middleware('throttle:admin-sensitive')->name('action');
                    Route::get('/{media}/preview', 'preview')->name('preview');
                });
            });
            Route::prefix('news-editor')->name('news-editor.')->group(function (): void {
                Route::get('/', [ArticleCmsController::class, 'create'])->name('create');
                Route::get('/articles/{article}', [ArticleCmsController::class, 'edit'])->name('edit');
                Route::post('/operations/{operation}', [NewsEditorController::class, 'operate'])
                    ->whereIn('operation', NewsEditorController::OPERATIONS)->middleware('throttle:cms-writes')->name('operate');
                Route::middleware('can:ai.manage')->group(function (): void {
                    Route::get('/resources', [NewsEditorController::class, 'resources'])->name('resources');
                    Route::get('/runs/{run}', [NewsEditorController::class, 'status'])->name('runs.show');
                    Route::post('/runs/{run}/save', [NewsEditorController::class, 'save'])->middleware('throttle:cms-writes')->name('runs.save');
                    Route::post('/runs/{run}/cancel', [NewsEditorController::class, 'cancel'])->middleware('throttle:cms-writes')->name('runs.cancel');
                });
            });
            Route::resource('news-posts', ArticleCmsController::class)->names('articles')->parameters(['news-posts' => 'article'])
                ->except(['show', 'destroy'])->middlewareFor(['store', 'update'], 'throttle:cms-writes');
            Route::get('/news-posts/{article}/preview', [ArticleCmsController::class, 'preview'])->name('articles.preview');
            Route::get('/news-posts/{article}/validation', [EditorialValidationController::class, 'show'])->name('articles.validation');
            Route::post('/news-posts/{article}/validation/{action}', [EditorialValidationController::class, 'action'])->whereIn('action', ['analyze', 'assess', 'risk', 'advisory'])->middleware('throttle:admin-sensitive')->name('articles.validation.action');
            Route::post('/news-posts/{article}/actions/{action}', [ArticleCmsController::class, 'action'])
                ->whereIn('action', ArticleCmsService::ACTIONS)->middleware('throttle:admin-sensitive')->name('articles.action');
            Route::middleware('can:categories.manage')->group(function (): void {
                Route::post('/categories/reference-catalog', [CategoryCmsController::class, 'addReferenceCatalog'])
                    ->middleware(['can:settings.manage', 'throttle:admin-sensitive'])->name('categories.reference-catalog');
                Route::resource('categories', CategoryCmsController::class)->except('show')->middlewareFor(['store', 'update', 'destroy'], 'throttle:cms-writes');
            });
            Route::middleware('can:pages.manage')->group(function (): void {
                Route::resource('pages', PageCmsController::class)->except(['show', 'destroy'])->middlewareFor(['store', 'update'], 'throttle:cms-writes');
                Route::get('/pages/{page}/preview', [PageCmsController::class, 'preview'])->name('pages.preview');
                Route::post('/pages/{page}/actions/{action}', [PageCmsController::class, 'action'])
                    ->whereIn('action', ['publish', 'archive', 'delete'])->middleware('throttle:admin-sensitive')->name('pages.action');
            });
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('/statistics', DashboardController::class)->name('statistics');
            Route::get('/reports', DashboardController::class)->middleware('can:viewAny,App\Models\Article')->name('reports');
            Route::get('/analyze-report', DashboardController::class)->name('analysis');
            Route::get('/search', [DashboardController::class, 'search'])->name('search');
            Route::view('/help', 'admin.workspace-help')->name('help');
            Route::get('/security/password', [PasswordController::class, 'edit'])->name('password.edit');
            Route::put('/security/password', [PasswordController::class, 'update'])
                ->middleware('throttle:admin-sensitive')
                ->name('password.update');
            Route::get('/security/permissions', AccessOverviewController::class)
                ->middleware('can:settings.manage')
                ->name('security.permissions');

            Route::get('/settings/legal', [PageCmsController::class, 'legal'])->middleware('can:pages.manage')->name('settings.legal');

            Route::middleware('can:settings.manage')->group(function (): void {
                Route::get('/settings/company', [WebsiteSettingsController::class, 'branding'])->name('settings.company');
                Route::put('/settings/company', [WebsiteSettingsController::class, 'updateBranding'])
                    ->middleware('throttle:admin-sensitive')->name('settings.company.update');
                Route::get('/settings/logo', [WebsiteSettingsController::class, 'branding'])->name('settings.logo');
                Route::put('/settings/logo', [WebsiteSettingsController::class, 'updateBranding'])
                    ->middleware('throttle:admin-sensitive')->name('settings.logo.update');
                Route::get('/settings/branding', [WebsiteSettingsController::class, 'branding'])->name('settings.branding');
                Route::put('/settings/branding', [WebsiteSettingsController::class, 'updateBranding'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.branding.update');

                Route::get('/settings/navigation', [WebsiteSettingsController::class, 'navigation'])->name('settings.navigation');
                Route::post('/settings/navigation', [WebsiteSettingsController::class, 'storeNavigation'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.navigation.store');
                Route::get('/settings/navigation/{navigationItem}/edit', [WebsiteSettingsController::class, 'editNavigation'])
                    ->name('settings.navigation.edit');
                Route::put('/settings/navigation/{navigationItem}', [WebsiteSettingsController::class, 'updateNavigation'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.navigation.update');
                Route::delete('/settings/navigation/{navigationItem}', [WebsiteSettingsController::class, 'destroyNavigation'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.navigation.destroy');

                Route::get('/settings/homepage', [WebsiteSettingsController::class, 'homepage'])->name('settings.homepage');
                Route::put('/settings/homepage', [WebsiteSettingsController::class, 'updateHomepage'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.homepage.update');

                Route::prefix('/settings/footer/follow-us')->name('settings.footer.follow-us')->group(function (): void {
                    Route::get('/', [WebsiteSettingsController::class, 'followUs']);
                    Route::get('/{navigationItem}/edit', [WebsiteSettingsController::class, 'followUs'])->name('.edit');
                    Route::post('/', [WebsiteSettingsController::class, 'storeNavigation'])->middleware('throttle:cms-writes')->name('.store');
                    Route::put('/{navigationItem}', [WebsiteSettingsController::class, 'updateNavigation'])->middleware('throttle:cms-writes')->name('.update');
                    Route::delete('/{navigationItem}', [WebsiteSettingsController::class, 'destroyNavigation'])->middleware('throttle:cms-writes')->name('.destroy');
                });
                Route::get('/settings/footer', [WebsiteSettingsController::class, 'footer'])->name('settings.footer');
                Route::put('/settings/footer', [WebsiteSettingsController::class, 'updateFooter'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.footer.update');
                Route::post('/settings/footer/reference-links', [WebsiteSettingsController::class, 'addFooterReferenceLinks'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.footer.reference-links');

                Route::get('/settings/language', [WorkspaceSettingsController::class, 'language'])->name('settings.language');
                Route::put('/settings/language', [WorkspaceSettingsController::class, 'updateLanguage'])
                    ->middleware('throttle:admin-sensitive')->name('settings.language.update');
                Route::put('/settings/logo/icon', [WorkspaceSettingsController::class, 'updateIcon'])
                    ->middleware('throttle:admin-sensitive')->name('settings.logo.icon');
                Route::get('/settings/seo', [WorkspaceSeoController::class, 'show'])->name('settings.seo');
                Route::get('/settings/search-defaults', [WebsiteSettingsController::class, 'searchDefaults'])->name('settings.search-defaults');
                Route::put('/settings/seo/profile', [WorkspaceSeoController::class, 'save'])
                    ->middleware('throttle:admin-sensitive')->name('settings.seo.profile');
                Route::prefix('/social/page-urls')->name('social.urls')->middleware('can:social.manage')
                    ->controller(WebsiteSettingsController::class)->group(function (): void {
                        Route::get('/', 'followUs');
                        Route::get('/{navigationItem}/edit', 'followUs')->name('.edit');
                        Route::post('/', 'storeNavigation')->middleware('throttle:cms-writes')->name('.store');
                        Route::put('/{navigationItem}', 'updateNavigation')->middleware('throttle:cms-writes')->name('.update');
                        Route::delete('/{navigationItem}', 'destroyNavigation')->middleware('throttle:cms-writes')->name('.destroy');
                    });
                Route::put('/settings/seo', [WebsiteSettingsController::class, 'updateSeo'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.seo.update');
                Route::put('/settings/seo/redirects', [WebsiteSettingsController::class, 'saveRedirect'])
                    ->middleware('throttle:admin-sensitive')
                    ->name('settings.seo.redirects.save');
            });
        });
    });
