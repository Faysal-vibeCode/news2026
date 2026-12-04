<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

final class Phase131SocialFixtures
{
    public static function config(): array
    {
        return [
            'social.instagram.client_id' => '731', 'social.instagram.client_secret' => 'synthetic-instagram-secret',
            'social.threads.client_id' => '732', 'social.threads.client_secret' => 'synthetic-threads-secret',
            'social.linkedin.client_id' => 'linkedin-fixture', 'social.linkedin.client_secret' => 'synthetic-linkedin-secret',
            'social.pinterest.client_id' => '733', 'social.pinterest.client_secret' => 'synthetic-pinterest-secret',
        ];
    }

    public static function response(Request $request): mixed
    {
        $url = parse_url($request->url());
        $host = $url['host'] ?? '';
        $path = $url['path'] ?? '';
        $key = $host.$path;
        $expires = now()->addDays(30)->timestamp;
        $token = fn ($provider) => ['access_token' => 'synthetic-'.$provider.'-long', 'token_type' => 'bearer', 'expires_in' => 2592000];
        $board = ['id' => '88001', 'name' => 'Fixture Public Board', 'owner' => ['username' => 'fixture_owner'], 'privacy' => 'PUBLIC'];
        if ($key === 'api.linkedin.com/rest/posts' && $request->method() === 'POST') {
            return Http::response('', 201, ['x-restli-id' => 'urn:li:share:99001']);
        }
        if ($host === 'graph.instagram.com' || $host === 'graph.threads.com') {
            $path = preg_replace('~^/v[0-9]+\.[0-9]+/~', '/', $path);
            $key = $host.$path;
        }
        $data = match ($key) {
            'api.instagram.com/oauth/access_token' => ['data' => [[
                'access_token' => 'synthetic-instagram-short', 'user_id' => '17001', 'permissions' => 'instagram_business_basic,instagram_business_content_publish',
            ]]],
            'graph.instagram.com/access_token', 'graph.instagram.com/refresh_access_token' => $token('instagram'),
            'graph.instagram.com/me' => ['user_id' => '17001', 'username' => 'fixture_instagram'],
            'graph.instagram.com/17001/content_publishing_limit' => ['data' => [['quota_usage' => 0]]],
            'graph.instagram.com/17001/media' => ['id' => '17101'],
            'graph.instagram.com/17101' => ['id' => '17101', 'status_code' => 'FINISHED'],
            'graph.instagram.com/17001/media_publish' => ['id' => '17901'],
            'graph.threads.com/oauth/access_token' => ['user_id' => 18001, 'access_token' => 'synthetic-threads-short'],
            'graph.threads.com/access_token', 'graph.threads.com/refresh_access_token' => $token('threads'),
            'graph.threads.com/debug_token' => ['data' => [
                'type' => 'USER', 'is_valid' => true, 'user_id' => '18001', 'expires_at' => $expires,
                'scopes' => ['threads_basic', 'threads_content_publish'],
            ]],
            'graph.threads.com/me' => ['id' => '18001', 'username' => 'fixture_threads'],
            'graph.threads.com/18001/threads' => ['id' => '18101'],
            'graph.threads.com/18101' => ['id' => '18101', 'status' => 'FINISHED'],
            'graph.threads.com/18001/threads_publish' => ['id' => '18901'],
            'www.linkedin.com/oauth/v2/accessToken' => $token('linkedin'),
            'www.linkedin.com/oauth/v2/introspectToken' => ['active' => true, 'client_id' => 'linkedin-fixture', 'scope' => 'openid,profile,w_member_social', 'expires_at' => $expires],
            'api.linkedin.com/v2/userinfo' => ['sub' => 'fixtureMember_1', 'name' => 'Fixture LinkedIn Member'],
            'api.pinterest.com/v5/oauth/token' => $token('pinterest') + [
                'scope' => 'boards:read pins:write user_accounts:read', 'refresh_token' => 'synthetic-pinterest-refresh', 'refresh_token_expires_in' => 5184000,
            ],
            'api.pinterest.com/v5/user_account' => ['account_type' => 'BUSINESS', 'username' => 'fixture_owner'],
            'api.pinterest.com/v5/boards' => ['items' => [$board, array_replace($board, ['id' => '88002', 'privacy' => 'SECRET', 'name' => 'Fixture Secret Board'])]],
            'api.pinterest.com/v5/boards/88001' => $board,
            'api.pinterest.com/v5/pins' => ['id' => '88901', 'board_id' => '88001'],
            'graph.facebook.com/v27.0/4401/photos' => ['id' => '245', 'post_id' => '4401_245'],
            'api.x.com/2/media/upload' => ['data' => ['id' => '33401', 'expires_after_secs' => 600, 'processing_info' => ['state' => 'succeeded']]],
            default => null,
        };
        if ($data === null) {
            return null;
        }

        return Http::response($data, $key === 'api.pinterest.com/v5/pins' ? 201 : 200);
    }
}
