<?php

namespace Tests\Support;

use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use App\Services\ArticleCmsService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class SocialFixtures
{
    public const TELEGRAM_TOKEN = '12345678:synthetic_telegram_fixture_1234';

    public static function transport(?callable $override = null, string $connection = 'sync'): void
    {
        config([
            'social.allow_test_transport' => true, 'social.live_requests_enabled' => false,
            'social.authorized_providers' => [], 'social.origin' => 'https://social-news.example.test',
            'social.media_origin' => 'https://images.example.test', 'social.queue_connection' => $connection,
            'social.facebook.client_id' => '701', 'social.facebook.client_secret' => 'synthetic-facebook-secret',
            'social.x.client_id' => 'synthetic-x-client', 'social.x.client_secret' => 'synthetic-x-secret',
        ] + Phase131SocialFixtures::config());
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($override) {
            $custom = $override ? $override($request) : null;
            if ($custom !== null) {
                return $custom;
            }
            $phaseResponse = Phase131SocialFixtures::response($request);
            if ($phaseResponse !== null) {
                return $phaseResponse;
            }
            $url = $request->url();
            $path = parse_url($url, PHP_URL_PATH);
            $body = match (true) {
                str_starts_with($url, 'https://api.telegram.org/') => self::telegram($request, basename($path)),
                str_starts_with($url, 'https://graph.facebook.com/') => self::facebook($path),
                str_starts_with($url, 'https://api.x.com/') => self::x($path),
                default => throw new \RuntimeException('Unexpected isolated social endpoint.'),
            };

            return Http::response($body, $path === '/2/tweets' ? 201 : 200, ['Content-Type' => 'application/json']);
        });
    }

    private static function telegram(Request $request, string $method): array
    {
        if (! str_contains($request->url(), '/bot'.self::TELEGRAM_TOKEN.'/')) {
            throw new \RuntimeException('Unexpected fixture credential.');
        }
        $channel = ['id' => -10012345678, 'type' => 'channel', 'title' => 'Fixture News Channel', 'username' => 'fixture_news'];
        $result = match ($method) {
            'getMe' => ['id' => 12345678, 'is_bot' => true],
            'getChat' => $channel,
            'getChatMember' => ['status' => 'administrator', 'can_post_messages' => true, 'user' => ['id' => 12345678]],
            'sendMessage', 'sendPhoto' => ['message_id' => 241, 'chat' => $channel],
            default => throw new \RuntimeException('Unexpected Telegram fixture method.'),
        };

        return ['ok' => true, 'result' => $result];
    }

    private static function facebook(string $path): array
    {
        return match (basename($path)) {
            'access_token' => ['access_token' => 'synthetic-meta-user'],
            'accounts' => ['data' => [
                ['id' => '4401', 'name' => 'Fixture Facebook Page', 'access_token' => 'synthetic-meta-page', 'tasks' => ['CREATE_CONTENT']],
                ['id' => '4402', 'name' => 'Unowned Fixture Page', 'access_token' => 'synthetic-denied', 'tasks' => ['ANALYZE']],
            ]],
            'debug_token' => ['data' => ['is_valid' => true, 'app_id' => '701', 'type' => 'PAGE', 'scopes' => ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts'], 'expires_at' => now()->addHours(2)->timestamp]],
            'me' => ['id' => '4401', 'name' => 'Fixture Facebook Page'],
            'feed' => ['id' => '4401_241'],
            default => throw new \RuntimeException('Unexpected Meta fixture method.'),
        };
    }

    private static function x(string $path): array
    {
        return match ($path) {
            '/2/oauth2/token' => ['token_type' => 'bearer', 'scope' => 'tweet.read tweet.write users.read offline.access'.(config('social.x.media_enabled') ? ' media.write' : ''), 'expires_in' => 7200, 'access_token' => 'synthetic-x-access', 'refresh_token' => 'synthetic-x-refresh'],
            '/2/users/me' => ['data' => ['id' => '8822', 'name' => 'Fixture X Account']],
            '/2/oauth2/revoke' => [],
            '/2/tweets' => ['data' => ['id' => '333241']],
            default => throw new \RuntimeException('Unexpected X fixture method.'),
        };
    }

    public static function article(User $actor, Category $category, Media $image, string $slug, bool $publish = true): Article
    {
        $cms = app(ArticleCmsService::class);
        $article = $cms->save(null, [
            'revision_id' => 0, 'locale' => 'en', 'headline' => 'Synthetic bulletin '.Str::random(12),
            'slug' => $slug, 'summary' => 'Synthetic summary for distribution contract testing.',
            'body' => '<p>Editorial fixture for isolated distribution. No public news reporting is represented.</p>',
            'author_id' => $actor->id, 'category_id' => $category->id, 'content_type' => 'news',
            'featured_media_id' => $image->id, 'is_featured' => false, 'is_story' => false, 'robots_index' => false,
            'sources' => [['url' => 'https://evidence.example.test/'.$slug, 'publisher_name' => 'Synthetic source', 'source_type' => 'official', 'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'Synthetic evidence.', 'verification_notes' => 'Synthetic human-reviewed fixture.']],
        ], $actor);
        if ($publish) {
            foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
                $article = $cms->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Synthetic human editorial decision.'], $actor);
            }
        }

        return $article;
    }

    public static function settings(Category $category, int $version, array $override = []): array
    {
        return $override + [
            'version' => $version, 'enabled' => true, 'platforms' => ['facebook', 'telegram', 'x'],
            'categories' => [$category->id], 'locales' => ['en'], 'delay_minutes' => 0,
            'daily_limit' => 20, 'account_daily_limit' => 10, 'max_concurrent' => 2, 'timezone' => 'Asia/Dhaka',
        ];
    }
}
