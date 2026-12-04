<?php

// Local QA server only: credentials stay in the gitignored .env.testing file.
require dirname(__DIR__).'/bootstrap.php';

if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test') {
    http_response_code(503);
    exit('Isolated CMS browser database is required.');
}

foreach (['APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8008', 'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database', 'SESSION_COOKIE' => 'news_cms_qa_session'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}

$public = realpath(dirname(__DIR__, 2).'/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($public.$path);
$publicStorage = realpath(dirname(__DIR__, 2).'/storage/app/public');
if ($path !== '/' && $file && (str_starts_with($file, $public.DIRECTORY_SEPARATOR)
    || (str_starts_with($path, '/storage/') && str_starts_with($file, $publicStorage.DIRECTORY_SEPARATOR))) && is_file($file)) {
    return false;
}

require $public.'/index.php';
