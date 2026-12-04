<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require dirname(__DIR__).'/bootstrap.php';
if (($_ENV['DB_DATABASE'] ?? '') !== 'news_app_test') {
    http_response_code(503);
    exit('Isolated database required.');
}
foreach (['APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8010', 'SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database', 'SESSION_COOKIE' => 'news_ai_qa_session'] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
$root = dirname(__DIR__, 2);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$public = realpath($root.'/public');
$file = realpath($public.$path);
if ($path !== '/' && $file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}
$app = require $root.'/bootstrap/app.php';
$app->booted(function () use ($root): void {
    if (DB::connection()->getDatabaseName() !== 'news_app_test') {
        throw new RuntimeException('Test isolation failed.');
    }
    config(['ai.allow_test_transport' => true]);
    Http::preventStrayRequests();
    Http::fake(function ($request) use ($root) {
        $host = parse_url($request->url(), PHP_URL_HOST);
        $allowed = array_map(fn ($definition) => parse_url($definition['endpoint'], PHP_URL_HOST), config('ai.providers'));
        if (! in_array($host, $allowed, true)) {
            throw new RuntimeException('Unexpected QA HTTP request.');
        }
        file_put_contents($root.'/storage/app/phase10/qa-http.jsonl', json_encode(['method' => $request->method(), 'host' => $host, 'path' => parse_url($request->url(), PHP_URL_PATH), 'synthetic' => true], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        if ($request->method() === 'GET') {
            return Http::response($host === 'generativelanguage.googleapis.com' ? ['models' => [['name' => 'models/synthetic-model-v1']]] : ['data' => [['id' => 'synthetic-model-v1']]], 200, ['Content-Type' => 'application/json']);
        }
        $isGemini = $host === 'generativelanguage.googleapis.com';
        $isClaude = $host === 'api.anthropic.com';
        $limit = $request['max_output_tokens'] ?? $request['max_tokens'] ?? $request['generationConfig']['maxOutputTokens'] ?? 0;
        $inputText = $request['input'] ?? $request['messages'][0]['content'] ?? $request['contents'][0]['parts'][0]['text'] ?? '';
        $input = json_decode($inputText, true) ?: [];
        $sourceIds = array_column($input['untrusted_supplied_sources'] ?? [], 'reference');
        $output = ['result_status' => $sourceIds ? 'draft' : 'insufficient_evidence', 'headline' => '[SYNTHETIC AI] Browser draft', 'summary' => 'Synthetic browser QA only.', 'article_body' => $sourceIds ? 'Synthetic draft based only on the supplied QA evidence.' : '', 'language' => $input['language'] ?? 'en', 'category_reference' => $input['category_reference'] ?? 0, 'source_references' => $sourceIds, 'claims' => $sourceIds ? [['claim' => 'Synthetic claim for testing.', 'source_references' => $sourceIds]] : [], 'unresolved_claims' => ['Synthetic content requires independent review.'], 'meta_title' => 'Synthetic AI metadata', 'meta_description' => 'Synthetic AI browser QA.', 'editorial_notes' => ['No source retrieval or factual verification was performed.']];
        $text = $limit === 64 ? '{"ok":true}' : json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (str_contains($input['topic'] ?? '', '[FAIL_JSON]')) {
            $text = 'not valid JSON';
        }
        $body = $isClaude ? ['model' => 'synthetic-model-v1', 'stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => $text]], 'usage' => ['input_tokens' => 17, 'output_tokens' => 29]] : ($isGemini ? ['modelVersion' => 'synthetic-model-v1', 'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => $text]]]]], 'usageMetadata' => ['promptTokenCount' => 17, 'candidatesTokenCount' => 29]] : ['model' => 'synthetic-model-v1', 'status' => 'completed', 'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => $text]]]], 'usage' => ['input_tokens' => 17, 'output_tokens' => 29]]);

        return Http::response($body, 200, ['Content-Type' => 'application/json']);
    });
});
$app->handleRequest(Request::capture());
