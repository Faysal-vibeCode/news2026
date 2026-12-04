<?php

namespace Tests\Feature;

use App\Enums\SocialDeliveryStatus as Status;
use App\Models\Category;
use App\Models\Media;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Services\Social\SocialAccounts;
use App\Services\Social\SocialConfiguration;
use App\Services\Social\SocialDistribution;
use App\Services\Social\SocialRegistry;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\SocialFixtures;
use Tests\TestCase;

final class ExtendedSocialDistributionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private Media $image;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
        $this->actingAs($this->owner);
        $this->category = Category::factory()->create(['is_active' => true]);
        config(['media.public_disk' => 'public', 'filesystems.disks.public.url' => 'https://images.example.test']);
        Storage::fake('public');
        $canvas = imagecreatetruecolor(640, 360);
        ob_start();
        imagejpeg($canvas);
        $bytes = ob_get_clean();
        Storage::disk('public')->put('media/extended-social.jpg', $bytes);
        $this->image = Media::factory()->create([
            'disk' => 'public', 'storage_key' => 'media/extended-social.jpg', 'visibility' => 'public', 'rights_status' => 'cleared',
            'mime_type' => 'image/jpeg', 'alt_text' => 'Synthetic grey square on a plain background', 'attribution' => 'Fixture editorial desk',
            'variants_json' => ['width' => 640, 'fallback' => 'jpg', 'files' => [[
                'disk' => 'public', 'key' => 'media/extended-social.jpg', 'width' => 640, 'height' => 360,
                'format' => 'jpg', 'bytes' => strlen($bytes), 'checksum' => hash('sha256', $bytes),
            ]]],
        ]);
        SocialFixtures::transport();
        Queue::fake();
    }

    private function active(string $provider, string $destination, bool $image = false): SocialAccount
    {
        $adapter = app(SocialRegistry::class)->oauth($provider);
        $choices = $adapter->exchange('fixture-code', 'https://social-news.example.test/admin/social/callback/'.$provider, str_repeat('a', 64));
        $this->assertArrayHasKey($destination, $choices);
        $accounts = app(SocialAccounts::class);
        $account = $accounts->link($provider, $choices[$destination]['credentials'], $destination, $this->owner);
        $this->assertFalse($account->is_active);
        $accounts->configure($account->id, ['enabled' => true, 'image' => $image, 'locale' => 'en', 'version' => $account->authorization_version], $this->owner);

        return $account->refresh();
    }

    private function start(string $platform): SocialDelivery
    {
        app(SocialConfiguration::class)->save(SocialFixtures::settings($this->category, 0, ['platforms' => [$platform]]), $this->owner);
        $article = SocialFixtures::article($this->owner, $this->category, $this->image, 'extended-social-'.Str::lower(Str::random(10)));
        $event = $article->publicationEvents()->sole();
        $service = app(SocialDistribution::class);
        $this->assertSame(1, $service->fanOut($event->id));
        $this->assertSame(0, $service->fanOut($event->id));

        return $event->socialDeliveries()->sole();
    }

    public function test_facebook_discovers_later_pages_and_ignores_cursor_cycles_and_foreign_urls(): void
    {
        SocialFixtures::transport(function (Request $request) {
            if (str_contains($request->url(), '/v27.0/me?')) {
                return Http::response(['id' => '4409', 'name' => 'Later Active Page']);
            }
            if (! str_contains($request->url(), '/me/accounts?')) {
                return null;
            }
            $record = ['name' => 'First eligible Page', 'access_token' => 'first-eligible-token', 'tasks' => ['CREATE_CONTENT']];
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
            $after = $query['after'] ?? null;
            $rows = $after === 'cursor-2'
                ? [['id' => '4401'] + array_replace($record, ['name' => 'Duplicate Page']), ['id' => '4409'] + array_replace($record, ['name' => 'Later Active Page'])]
                : [['id' => '4401'] + $record, ['id' => '4408'] + array_replace($record, ['tasks' => ['ANALYZE']])];

            return Http::response(['data' => $rows, 'paging' => ['next' => 'https://invalid.example.test/untrusted-pagination', 'cursors' => ['after' => 'cursor-2']]]);
        });
        $response = $this->post('/admin/social/connect/facebook', ['confirm' => 'yes'])->assertStatus(303);
        $this->withCookie(config('session.cookie'), session()->getId());
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get('/admin/social/callback/facebook?state='.$query['state'].'&code=fixture-code')->assertRedirect('/admin/social');
        $this->get('/admin/social')->assertOk()->assertSee('First eligible Page')->assertSee('Later Active Page')
            ->assertDontSee('Duplicate Page')->assertDontSee('first-eligible-token');
        $this->post('/admin/social/confirm', ['destination' => '4409', 'confirm' => 'yes'])->assertRedirect('/admin/social');
        $page = SocialAccount::sole();
        $this->assertSame('4409', $page->remote_account_key);
        $this->assertSame('verified', $page->permission_state);
        $this->assertFalse($page->is_active);
        $this->assertCount(2, Http::recorded(fn (Request $request) => str_contains($request->url(), '/me/accounts?')));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'invalid.example.test'));
    }

    public function test_facebook_photo_receipt_requires_a_post_id_and_keeps_credit(): void
    {
        $this->active('facebook', '4401', true);
        $delivery = $this->start('facebook');
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('4401_245', $delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/4401/photos') && $req['published'] === true
            && $req['url'] === 'https://images.example.test/media/extended-social.jpg'
            && str_contains($req['caption'], 'Fixture editorial desk') && str_contains($req['caption'], $delivery->payload_json['url'])
            && $req['alt_text_custom'] === $this->image->alt_text);
    }

    public function test_facebook_discovery_caps_distinct_cursor_requests(): void
    {
        $pages = 0;
        SocialFixtures::transport(function (Request $request) use (&$pages) {
            if (! str_contains($request->url(), '/me/accounts?')) {
                return null;
            }
            $pages++;

            return Http::response(['data' => [], 'paging' => ['next' => 'https://graph.facebook.com/next', 'cursors' => ['after' => 'unique-'.$pages]]]);
        });
        $choices = app(SocialRegistry::class)->oauth('facebook')->exchange('fixture-code', 'https://social-news.example.test/admin/social/callback/facebook', '');
        $this->assertSame([], $choices);
        $this->assertSame(5, $pages);
    }

    public function test_facebook_photo_only_receipt_becomes_unknown_and_is_never_reissued(): void
    {
        SocialFixtures::transport(fn (Request $req) => str_ends_with($req->url(), '/4401/photos') ? Http::response(['id' => '245']) : null);
        $this->active('facebook', '4401', true);
        $delivery = $this->start('facebook');
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertSame(Status::Unknown, $delivery->refresh()->status);
        $this->assertNull($delivery->remote_post_id);
        $this->travel(3)->minutes();
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertCount(1, Http::recorded(fn (Request $req) => str_ends_with($req->url(), '/4401/photos')));
    }

    public function test_instagram_persists_container_through_polling_and_uses_final_post_receipt(): void
    {
        $poll = 0;
        SocialFixtures::transport(function (Request $req) use (&$poll) {
            if (str_contains($req->url(), '/17101?') && ++$poll === 1) {
                return Http::response(['id' => '17101', 'status_code' => 'IN_PROGRESS']);
            }

            return null;
        });
        $this->image->update(['rights_source' => 'AI-generated fixture illustration']);
        $this->active('instagram', '17001');
        $delivery = $this->start('instagram');
        $service = app(SocialDistribution::class);
        $service->deliver($delivery->id);
        $this->assertSame(['id' => '17101', 'ready' => false, 'steps' => 1], $delivery->refresh()->provider_media_json);
        $this->assertNull($delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/17001/media') && $req['is_ai_generated'] === true);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertFalse($delivery->refresh()->provider_media_json['ready']);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertTrue($delivery->refresh()->provider_media_json['ready']);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('17901', $delivery->remote_post_id);
        $this->assertSame(4, $delivery->attempt_count);
        $this->assertCount(1, Http::recorded(fn (Request $req) => str_ends_with($req->url(), '/17001/media')));
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/17001/media_publish') && $req['creation_id'] === '17101');
    }

    public function test_instagram_checks_current_authority_before_publishing_a_prepared_container(): void
    {
        $account = $this->active('instagram', '17001');
        $delivery = $this->start('instagram');
        $service = app(SocialDistribution::class);
        $service->deliver($delivery->id);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertTrue($delivery->refresh()->provider_media_json['ready']);
        app(SocialAccounts::class)->disconnect($account->id, $account->authorization_version, false, $this->owner);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Skipped, $delivery->refresh()->status);
        Http::assertNotSent(fn (Request $req) => str_ends_with($req->url(), '/media_publish'));
    }

    public function test_media_processing_limit_never_recreates_a_container(): void
    {
        SocialFixtures::transport(fn (Request $req) => str_contains($req->url(), '/17101?') ? Http::response(['id' => '17101', 'status_code' => 'IN_PROGRESS']) : null);
        $this->active('instagram', '17001');
        $delivery = $this->start('instagram');
        $service = app(SocialDistribution::class);
        for ($step = 0; $step < 7; $step++) {
            $service->deliver($delivery->id);
            $this->travel(61)->seconds();
        }
        $this->assertSame(Status::Failed, $delivery->refresh()->status);
        $this->assertSame('media_processing_limit_reached', $delivery->last_error_redacted);
        $this->assertCount(1, Http::recorded(fn (Request $req) => str_ends_with($req->url(), '/17001/media')));
        $this->assertCount(5, Http::recorded(fn (Request $req) => str_contains($req->url(), '/17101?')));
        Http::assertNotSent(fn (Request $req) => str_ends_with($req->url(), '/media_publish'));
    }

    public function test_threads_container_is_reused_after_a_confirmed_final_publish_rate_limit(): void
    {
        $submissions = 0;
        SocialFixtures::transport(function (Request $req) use (&$submissions) {
            if (str_ends_with($req->url(), '/threads_publish') && ++$submissions === 1) {
                return Http::response([], 429, ['Retry-After' => '120']);
            }

            return null;
        });
        $account = $this->active('threads', '18001');
        $this->travel(25)->hours();
        app(SocialAccounts::class)->refresh($account->id, $account->authorization_version, $this->owner);
        Http::assertSent(fn (Request $req) => str_contains($req->url(), '/refresh_access_token?') && $req['grant_type'] === 'th_refresh_token');
        $delivery = $this->start('threads');
        $service = app(SocialDistribution::class);
        $service->deliver($delivery->id);
        $this->assertSame('18101', $delivery->refresh()->provider_media_json['id']);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::RetryWait, $delivery->refresh()->status);
        $this->travel(119)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(1, $submissions);
        $this->travel(2)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('18901', $delivery->remote_post_id);
        $this->assertCount(1, Http::recorded(fn (Request $req) => str_ends_with($req->url(), '/18001/threads')));
    }

    public function test_threads_image_waits_for_status_and_discloses_marked_generated_content(): void
    {
        $this->image->update(['rights_source' => 'AI-generated fixture illustration']);
        $this->active('threads', '18001', true);
        $delivery = $this->start('threads');
        $service = app(SocialDistribution::class);
        $service->deliver($delivery->id);
        $this->assertFalse($delivery->refresh()->provider_media_json['ready']);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/18001/threads')
            && $req['media_type'] === 'IMAGE' && $req['is_made_with_ai'] === true);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertTrue($delivery->refresh()->provider_media_json['ready']);
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame('18901', $delivery->refresh()->remote_post_id);
    }

    public function test_linkedin_member_article_requires_a_valid_created_receipt_header(): void
    {
        $this->active('linkedin', 'fixtureMember_1');
        $delivery = $this->start('linkedin');
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('urn:li:share:99001', $delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/rest/posts') && $req->hasHeader('LinkedIn-Version', '202608')
            && $req['author'] === 'urn:li:person:fixtureMember_1' && $req['content']['article']['source'] === $delivery->payload_json['url']);
    }

    public function test_pinterest_lists_only_open_owned_boards_and_publishes_a_pin_with_article_link(): void
    {
        $choices = app(SocialRegistry::class)->oauth('pinterest')->exchange('fixture-code', 'https://social-news.example.test/admin/social/callback/pinterest', '');
        $this->assertArrayNotHasKey('88002', $choices);
        $this->active('pinterest', '88001');
        $delivery = $this->start('pinterest');
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('88901', $delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/v5/pins') && $req['board_id'] === '88001'
            && $req['link'] === $delivery->payload_json['url'] && $req['media_source']['url'] === $delivery->payload_json['image_url']);
    }

    public function test_pinterest_refresh_rotates_the_encrypted_grant_and_rechecks_board_owner(): void
    {
        SocialFixtures::transport(fn (Request $req) => str_ends_with($req->url(), '/v5/oauth/token') && $req['grant_type'] === 'refresh_token'
            ? Http::response([
                'access_token' => 'synthetic-pinterest-rotated', 'token_type' => 'bearer',
                'scope' => 'boards:read pins:write user_accounts:read', 'expires_in' => 2592000,
                'refresh_token' => 'synthetic-pinterest-rotated-refresh', 'refresh_token_expires_in' => 5184000,
            ]) : null);
        $account = $this->active('pinterest', '88001');
        app(SocialAccounts::class)->refresh($account->id, $account->authorization_version, $this->owner);
        $this->assertSame('synthetic-pinterest-rotated-refresh', $account->refresh()->encrypted_credentials['refresh_token']);
        $this->assertStringNotContainsString('synthetic-pinterest-rotated', $account->getRawOriginal('encrypted_credentials'));
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/v5/boards/88001')
            && $req->hasHeader('Authorization', 'Bearer synthetic-pinterest-rotated'));
    }

    public function test_x_image_uses_managed_bytes_under_media_write_and_preserves_final_receipt(): void
    {
        config(['social.x.media_enabled' => true]);
        $this->active('x', '8822', true);
        $delivery = $this->start('x');
        $service = app(SocialDistribution::class);
        $service->deliver($delivery->id);
        $this->assertTrue($delivery->refresh()->provider_media_json['ready']);
        $this->assertNull($delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/2/media/upload') && $req['media_category'] === 'tweet_image'
            && $req['media'] === base64_encode(Storage::disk('public')->get('media/extended-social.jpg')));
        $this->travel(61)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('333241', $delivery->remote_post_id);
        Http::assertSent(fn (Request $req) => str_ends_with($req->url(), '/2/tweets') && $req['media']['media_ids'] === ['33401']);
    }

    public function test_x_rejects_changed_managed_image_bytes_before_upload(): void
    {
        config(['social.x.media_enabled' => true]);
        $this->active('x', '8822', true);
        $delivery = $this->start('x');
        Storage::disk('public')->put('media/extended-social.jpg', 'changed synthetic bytes');
        app(SocialDistribution::class)->deliver($delivery->id);
        $this->assertSame(Status::Failed, $delivery->refresh()->status);
        $this->assertSame('approved_public_image_unavailable', $delivery->last_error_redacted);
        Http::assertNotSent(fn (Request $req) => str_ends_with($req->url(), '/2/media/upload') || str_ends_with($req->url(), '/2/tweets'));
    }
}
