<?php

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require dirname(__DIR__).'/bootstrap.php';
if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test') {
    http_response_code(503);
    exit('Isolated database required.');
}
foreach (['APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8022', 'SESSION_DRIVER' => 'database', 'SESSION_COOKIE' => 'news_workspace_qa_session', 'CACHE_STORE' => 'database', 'AUTOMATION_QUEUE_CONNECTION' => 'sync'] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
$root = dirname(__DIR__, 2);
$public = realpath($root.'/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$static = realpath($public.$path);
if ($static && str_starts_with($static, $public.DIRECTORY_SEPARATOR) && is_file($static)) {
    return false;
}

$app = require $root.'/bootstrap/app.php';
$app->booted(function () use ($root): void {
    if (DB::connection()->getDatabaseName() !== 'news_app_test') {
        throw new RuntimeException('Test isolation failed.');
    }
    $clockFile = $root.'/storage/app/phase22-2/workspace-browser/clock.json';
    if (is_file($clockFile)) {
        Carbon::setTestNow(Carbon::parse(json_decode(file_get_contents($clockFile), true, 8, JSON_THROW_ON_ERROR)));
    }
    config([
        'ai.allow_test_transport' => true,
        'ai.queue_connection' => is_file($root.'/storage/app/phase22-2/workspace-browser/queue.flag') ? 'ai_database' : 'sync',
        'research.allow_test_transport' => true,
        'media.allow_local_test_storage' => true,
        'filesystems.disks.r2' => ['driver' => 'local', 'root' => $root.'/storage/app/phase22-2/workspace-browser/objects', 'throw' => true],
    ]);
    Http::preventStrayRequests();
    Http::fake(function ($request) {
        $path = parse_url($request->url(), PHP_URL_PATH);
        $host = parse_url($request->url(), PHP_URL_HOST);
        if ($host === 'publisher.workspace.example.test') {
            return $path === '/robots.txt'
                ? Http::response('User-agent: *', 200, ['Content-Type' => 'text/plain'])
                : Http::response('<?xml version="1.0"?><rss version="2.0"><channel><title>Fixture publisher</title><item><title>Harbor board meets</title><link>https://publisher.workspace.example.test/harbor</link><description>The harbor board met in public.</description><pubDate>'.now()->subHour()->toRfc2822String().'</pubDate></item></channel></rss>', 200, ['Content-Type' => 'application/rss+xml']);
        }
        if ($host === 'newsroom.workspace.example.test') {
            return $path === '/robots.txt'
                ? Http::response('User-agent: *', 200, ['Content-Type' => 'text/plain'])
                : Http::response('<?xml version="1.0"?><rss version="2.0"><channel><title>Fixture newsroom</title><item><title>Public session at the harbor</title><link>https://newsroom.workspace.example.test/session</link><description>Reporters observed the harbor board convene an open session.</description><pubDate>'.now()->subHour()->toRfc2822String().'</pubDate></item></channel></rss>', 200, ['Content-Type' => 'application/rss+xml']);
        }
        if ($host !== 'api.openai.com') {
            throw new RuntimeException('Unexpected fixture destination.');
        }
        if ($path === '/v1/images/generations') {
            [$width, $height] = array_map('intval', explode('x', $request['size']));
            $image = imagecreatetruecolor($width, $height);
            imagefill($image, 0, 0, imagecolorallocate($image, 27, 51, 82));
            imagefilledrectangle($image, 0, (int) ($height * .65), $width, $height, imagecolorallocate($image, 81, 154, 162));
            imagefilledellipse($image, (int) ($width * .7), (int) ($height * .33), 120, 120, imagecolorallocate($image, 224, 182, 109));
            ob_start();
            imagepng($image);

            return Http::response(['data' => [['b64_json' => base64_encode(ob_get_clean())]]]);
        }
        if ($path === '/v1/models') {
            return Http::response(['data' => [['id' => 'workspace-fixture-model']]]);
        }
        $input = json_decode($request['input'] ?? '', true) ?: [];
        $context = $input['editorial_input'] ?? [];
        if (($input['topic'] ?? '') === 'Fixture quota') {
            return Http::response(['error' => ['code' => 'insufficient_quota']], 429);
        }
        $references = array_column($input['untrusted_supplied_sources'] ?? [], 'reference');
        $reply = match (true) {
            ($request['max_output_tokens'] ?? 0) === 64 => ['ok' => true],
            ($context['target_locale'] ?? '') === 'bn' => ['headline' => 'বন্দর বোর্ডের সভা', 'summary' => 'বোর্ড সভা করেছে।', 'body' => 'বন্দর বোর্ড প্রকাশ্যে সভা করেছে।'],
            str_starts_with($request['instructions'] ?? '', 'Suggest localized') => [
                'seo_title' => $context['original']['headline'], 'seo_description' => $context['original']['summary'],
                'og_title' => $context['original']['headline'], 'og_description' => $context['original']['summary'], 'focus_keyword' => 'community library',
            ],
            ($context['scope'] ?? '') === 'selection' => ['selection' => 'The harbor board held a public meeting.'],
            ($context['scope'] ?? '') === 'headline' => ['headline' => 'Harbor board holds public meeting'],
            ($context['scope'] ?? '') === 'article' => ['headline' => 'Harbor board holds public meeting', 'summary' => 'The board met in public.', 'body' => 'The harbor board met in public.'],
            default => [
                'result_status' => 'draft', 'headline' => 'Harbor board meeting', 'summary' => 'The harbor board met in public.',
                'article_body' => 'The harbor board met in public.', 'language' => $input['language'] ?? 'en',
                'category_reference' => $input['category_reference'] ?? 0, 'source_references' => $references,
                'claims' => [['claim' => 'The harbor board met in public.', 'source_references' => $references]],
                'unresolved_claims' => [], 'meta_title' => 'Harbor board meeting', 'meta_description' => 'The harbor board met in public.',
                'editorial_notes' => ['Synthetic workspace QA.'],
            ],
        };

        return Http::response(['model' => 'workspace-fixture-model', 'status' => 'completed',
            'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => json_encode($reply, JSON_THROW_ON_ERROR)]]]]]);
    });
});

$app->handleRequest(Request::capture());
