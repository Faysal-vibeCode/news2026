<?php

use Illuminate\Http\Request;
use Tests\Support\SocialFixtures;

require dirname(__DIR__).'/bootstrap.php';
if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test') {
    http_response_code(503);
    exit('Isolated test database required.');
}
foreach (['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8013', 'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database', 'SESSION_COOKIE' => 'news_social_qa_session'] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
$root = dirname(__DIR__, 2);
$public = realpath($root.'/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($public.$path);
if ($path !== '/' && $file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}
$app = require $root.'/bootstrap/app.php';
$app->booted(fn () => SocialFixtures::transport(connection: 'social_database'));
$app->handleRequest(Request::capture());
