<?php

use App\Http\Controllers\Public\AdvertisingController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\DiscoveryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ListingController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Public site routes. Administrative routes stay in routes/admin.php.
*/

Route::get('/ads.txt', [AdvertisingController::class, 'sellers'])->middleware('no.cache')->name('ads.sellers');
Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [DiscoveryController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemaps/{locale}/{type}/{chunk}.xml', [DiscoveryController::class, 'part'])
    ->where(['locale' => '[a-zA-Z0-9-]{2,16}', 'type' => 'articles|categories|pages', 'chunk' => '[1-9][0-9]{0,6}'])->name('seo.sitemap.part');
Route::get('/news-sitemap.xml', [DiscoveryController::class, 'newsIndex'])->name('seo.news-sitemap');
Route::get('/news-sitemap-{chunk}.xml', [DiscoveryController::class, 'newsPart'])
    ->where('chunk', '[1-9][0-9]{0,6}')->name('seo.news-sitemap.part');
Route::get('/rss.xml', [DiscoveryController::class, 'feed'])->middleware('locale.context')->name('seo.feed');

Route::middleware(['locale.context', 'public.site'])->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/search', [SearchController::class, 'index'])
        ->middleware('throttle:search')
        ->name('search.index');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/category/{slug}', [CategoryController::class, 'show'])
        ->where('slug', '[^/]{1,200}')
        ->name('category.show');

    Route::get('/news/{slug}', [ArticleController::class, 'news'])
        ->where('slug', '[^/]{1,200}')
        ->name('news.show');

    Route::get('/stories', [ListingController::class, 'stories'])->name('stories.index');
    Route::get('/latest-news', [ListingController::class, 'latest'])->name('latest-news.index');
    Route::get('/all-news', [ListingController::class, 'allNews'])->name('all-news.index');

    Route::get('/blog', [ListingController::class, 'blog'])->name('blog.index');
    Route::get('/blog/{slug}', [ArticleController::class, 'blog'])
        ->where('slug', '[^/]{1,200}')
        ->name('blog.show');

    Route::get('/faq', [PageController::class, 'show'])->defaults('routeKey', 'faq')->name('pages.faq');
    Route::get('/about', [PageController::class, 'show'])->defaults('routeKey', 'about')->name('pages.about');
    Route::get('/contact', [PageController::class, 'show'])->defaults('routeKey', 'contact')->name('pages.contact');
    Route::get('/editorial-policy', [PageController::class, 'show'])->defaults('routeKey', 'editorial-policy')->name('pages.editorial-policy');
    Route::get('/corrections', [PageController::class, 'show'])->defaults('routeKey', 'corrections')->name('pages.corrections');
    Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('routeKey', 'privacy-policy')->name('pages.privacy-policy');
    Route::get('/terms', [PageController::class, 'show'])->defaults('routeKey', 'terms')->name('pages.terms');
    Route::get('/pages/{slug}', [PageController::class, 'custom'])->where('slug', '[^/]{1,180}')->name('pages.custom');

    Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');
    Route::get('/advertising-preferences', [AdvertisingController::class, 'preferences'])->middleware('no.cache')->name('ads.preferences');
    Route::post('/advertising-preferences', [AdvertisingController::class, 'save'])
        ->middleware(['no.cache', 'throttle:10,1'])->name('ads.preferences.save');
});
