<?php

require __DIR__.'/../vendor/autoload.php';

// The execution host can inject workspace .env values as real process env vars.
// PHPUnit <env> entries and Laravel's immutable Dotenv cannot override those,
// which would silently run the suite against the development database. Force
// the isolated, gitignored test environment before any application boot.
if (is_file(__DIR__.'/../.env.testing')) {
    Dotenv\Dotenv::createMutable(__DIR__.'/..', '.env.testing')->load();
}

foreach (['OPENAI_API_KEY', 'ANTHROPIC_API_KEY', 'GEMINI_API_KEY', 'XAI_API_KEY', 'PERPLEXITY_API_KEY'] as $aiKey) {
    $_ENV[$aiKey] = $_SERVER[$aiKey] = '';
    putenv($aiKey.'=');
}
$_ENV['AI_LIVE_REQUESTS_ENABLED'] = $_SERVER['AI_LIVE_REQUESTS_ENABLED'] = 'false';
foreach (['SOCIAL_FACEBOOK_APP_SECRET', 'SOCIAL_X_CLIENT_SECRET', 'SOCIAL_INSTAGRAM_APP_SECRET', 'SOCIAL_THREADS_APP_SECRET', 'SOCIAL_LINKEDIN_CLIENT_SECRET', 'SOCIAL_PINTEREST_APP_SECRET', 'SOCIAL_AUTHORIZED_PROVIDERS'] as $socialKey) {
    $_ENV[$socialKey] = $_SERVER[$socialKey] = '';
    putenv($socialKey.'=');
}
$_ENV['SOCIAL_LIVE_REQUESTS_ENABLED'] = $_SERVER['SOCIAL_LIVE_REQUESTS_ENABLED'] = 'false';
putenv('SOCIAL_LIVE_REQUESTS_ENABLED=false');
$_ENV['SOCIAL_X_MEDIA_ENABLED'] = $_SERVER['SOCIAL_X_MEDIA_ENABLED'] = 'false';
putenv('SOCIAL_X_MEDIA_ENABLED=false');
putenv('AI_LIVE_REQUESTS_ENABLED=false');
$_ENV['AI_OPENAI_WORKLOAD_ENABLED'] = $_SERVER['AI_OPENAI_WORKLOAD_ENABLED'] = 'false';
putenv('AI_OPENAI_WORKLOAD_ENABLED=false');
$_ENV['AI_ANTHROPIC_WORKLOAD_ENABLED'] = $_SERVER['AI_ANTHROPIC_WORKLOAD_ENABLED'] = 'false';
putenv('AI_ANTHROPIC_WORKLOAD_ENABLED=false');
$_ENV['AI_CLAUDE_OAUTH_ENABLED'] = $_SERVER['AI_CLAUDE_OAUTH_ENABLED'] = 'false';
putenv('AI_CLAUDE_OAUTH_ENABLED=false');
$_ENV['AI_LOCAL_OLLAMA_ENABLED'] = $_SERVER['AI_LOCAL_OLLAMA_ENABLED'] = 'false';
putenv('AI_LOCAL_OLLAMA_ENABLED=false');
$_ENV['AI_APPROVED_CUSTOM_ENDPOINT'] = $_SERVER['AI_APPROVED_CUSTOM_ENDPOINT'] = '';
putenv('AI_APPROVED_CUSTOM_ENDPOINT=');
$_ENV['RESEARCH_RETRIEVAL_ENABLED'] = $_SERVER['RESEARCH_RETRIEVAL_ENABLED'] = 'false';
putenv('RESEARCH_RETRIEVAL_ENABLED=false');
$_ENV['AUTOMATION_QUEUE_CONNECTION'] = $_SERVER['AUTOMATION_QUEUE_CONNECTION'] = 'sync';
putenv('AUTOMATION_QUEUE_CONNECTION=sync');

// PHPUnit and local QA must never inherit production object-storage credentials.
foreach (['R2_ACCOUNT_ID', 'R2_ACCESS_KEY_ID', 'R2_SECRET_ACCESS_KEY', 'R2_BUCKET', 'R2_PUBLIC_BUCKET', 'R2_ENDPOINT', 'R2_PUBLIC_URL'] as $storageKey) {
    $_ENV[$storageKey] = $_SERVER[$storageKey] = '';
    putenv($storageKey.'=');
}
foreach (['R2_PRIVATE_BUCKET_CONFIRMED', 'R2_VERIFICATION_ENABLED'] as $storageKey) {
    $_ENV[$storageKey] = $_SERVER[$storageKey] = 'false';
    putenv($storageKey.'=false');
}
foreach (['ADS_DIRECT_SERVING_ENABLED', 'ADS_SELLER_PUBLICATION_ENABLED', 'ADS_SITE_VERIFICATION_ENABLED', 'ADS_ISOLATED_FIXTURES'] as $adsFlag) {
    $_ENV[$adsFlag] = $_SERVER[$adsFlag] = 'false';
    putenv($adsFlag.'=false');
}
foreach (['ADSENSE_SERVING_ENABLED', 'ADSENSE_REPORTING_ENABLED', 'ADSENSE_CSP_REVIEWED'] as $adsenseFlag) {
    $_ENV[$adsenseFlag] = $_SERVER[$adsenseFlag] = 'false';
    putenv($adsenseFlag.'=false');
}
foreach (['ADSENSE_REPORTING_CLIENT_ID', 'ADSENSE_REPORTING_CLIENT_SECRET', 'ADSENSE_REPORTING_REDIRECT_URI'] as $adsenseSecret) {
    $_ENV[$adsenseSecret] = $_SERVER[$adsenseSecret] = '';
    putenv($adsenseSecret.'=');
}
