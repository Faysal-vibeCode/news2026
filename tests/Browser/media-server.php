<?php

use Illuminate\Http\Request;

require dirname(__DIR__).'/bootstrap.php';
if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test') {
    http_response_code(503);
    exit('Isolated test database required.');
}
foreach (['APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8009', 'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database', 'SESSION_COOKIE' => 'news_media_qa_session'] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
$root = dirname(__DIR__, 2);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (str_starts_with($path, '/qa-media/')) {
    $publicObjects = $root.'/storage/app/phase09/objects-public';
    $key = substr($path, 10);
    $resolved = realpath($publicObjects.'/'.$key);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || ! preg_match('#^media/[a-zA-Z0-9/_-]+\.(jpg|png|webp|avif)$#D', $key) || ! $resolved || ! str_starts_with($resolved, realpath($publicObjects).DIRECTORY_SEPARATOR) || ! is_file($resolved)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($resolved));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    readfile($resolved);

    return;
}
$public = realpath($root.'/public');
$file = realpath($public.$path);
if ($path !== '/' && $file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}
$app = require $root.'/bootstrap/app.php';
$app->booted(function () use ($root): void {
    config(['media.allow_local_test_storage' => true, 'filesystems.disks.r2' => ['driver' => 'local', 'root' => $root.'/storage/app/phase09/objects-private', 'throw' => true], 'filesystems.disks.r2_public' => ['driver' => 'local', 'root' => $root.'/storage/app/phase09/objects-public', 'url' => 'http://127.0.0.1:8009/qa-media', 'throw' => true]]);
});
$app->handleRequest(Request::capture());
