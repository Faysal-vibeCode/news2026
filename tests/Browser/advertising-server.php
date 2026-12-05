<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\AdSenseReportingFixtures;

require dirname(__DIR__).'/bootstrap.php';

if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test' || ($_SERVER['SERVER_PORT'] ?? '') !== '8014') {
    http_response_code(503);
    exit('Isolated advertising QA database and port required.');
}

foreach ([
    'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8014',
    'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'file', 'SESSION_COOKIE' => 'news_ads_qa_session',
    'ADS_ISOLATED_FIXTURES' => 'true',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}

$root = dirname(__DIR__, 2);
$public = realpath($root.'/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$phase141 = getenv('ADSENSE_PHASE141') === '1';
if ($phase141 && $path === '/__adsense_consent_fixture.js') {
    header('Content-Type: application/javascript');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    readfile(__DIR__.'/adsense-consent-fixture.js');
    exit;
}
if ($phase141 && $path === '/__adsense_fixture.js') {
    header('Content-Type: application/javascript');
    header('X-Content-Type-Options: nosniff');
    echo 'window.adsbygoogle = {push() { window.adsenseFixtureMounts = (window.adsenseFixtureMounts ?? 0) + 1; }};';
    exit;
}
$file = realpath($public.$path);
if ($path !== '/' && $file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}
if (preg_match('/\A\/storage\/qa\/phase14-[a-z-]+\.png\z/', $path)) {
    $fixture = $root.'/storage/app/public/'.substr($path, strlen('/storage/'));
    if (is_file($fixture)) {
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($fixture);
        exit;
    }
}

$app = require $root.'/bootstrap/app.php';
$queries = 0;
$app->afterBootstrapping(LoadConfiguration::class, function ($application): void {
    $cachePath = storage_path('framework/cache/phase14');
    $application['config']->set(['cache.stores.file.path' => $cachePath, 'cache.stores.file.lock_path' => $cachePath]);
});
$app->booted(function () use (&$queries, $phase141) {
    if ($phase141) {
        config([
            'advertising.adsense_loader_fixture' => true,
            'advertising.adsense_resource_origins' => [
                'frame' => ['https://fixture.example.com'], 'img' => ['https://fixture.example.com'], 'connect' => ['https://fixture.example.com'],
            ],
        ]);
        AdSenseReportingFixtures::install(callback: 'http://127.0.0.1:8014/admin/ads/reporting/callback');
    }
    DB::listen(static function () use (&$queries): void {
        $queries++;
    });
});
$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
$response->headers->set('X-Phase14-Queries', (string) $queries);
$response->send();
$kernel->terminate($request, $response);
