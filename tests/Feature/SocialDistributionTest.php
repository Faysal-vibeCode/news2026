<?php

namespace Tests\Feature;

use App\Enums\SocialDeliveryStatus as Status;
use App\Jobs\DeliverSocialPost;
use App\Models\Category;
use App\Models\Media;
use App\Models\PublicationEvent;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Services\ArticleCmsService;
use App\Services\Social\SocialAccounts;
use App\Services\Social\SocialConfiguration;
use App\Services\Social\SocialDistribution;
use App\Services\Social\SocialFailure;
use App\Services\Social\SocialTransport;
use App\Services\Social\XPosts;
use App\Support\PublicMediaPresenter;
use App\Support\PublicSocialProfile;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\SocialFixtures;
use Tests\TestCase;

final class SocialDistributionTest extends TestCase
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
        Storage::fake('public');
        Storage::disk('public')->put('social-fixture.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
        $this->image = Media::factory()->create(['disk' => 'public', 'storage_key' => 'social-fixture.png', 'visibility' => 'public', 'rights_status' => 'cleared', 'mime_type' => 'image/png']);
        SocialFixtures::transport();
        Queue::fake();
    }

    private function settings(array $override = []): void
    {
        $config = app(SocialConfiguration::class);
        $config->save(SocialFixtures::settings($this->category, $config->current()['version'], $override), $this->owner);
    }

    private function activate(SocialAccount $account, array $override = []): SocialAccount
    {
        app(SocialAccounts::class)->configure($account->id, $override + ['version' => $account->authorization_version, 'enabled' => true, 'locale' => 'en'], $this->owner);

        return $account->refresh();
    }

    private function telegram(bool $enable = true): SocialAccount
    {
        $account = app(SocialAccounts::class)->link('telegram', ['bot_token' => SocialFixtures::TELEGRAM_TOKEN], '@fixture_news', $this->owner);

        return $enable ? $this->activate($account) : $account;
    }

    private function x(): SocialAccount
    {
        $credential = app(XPosts::class)->exchange('fixture-code', 'https://social-news.example.test/admin/social/callback/x', str_repeat('a', 64))['8822']['credentials'];

        return $this->activate(app(SocialAccounts::class)->link('x', $credential, '8822', $this->owner));
    }

    private function event(bool $publish = true): ?PublicationEvent
    {
        $article = SocialFixtures::article($this->owner, $this->category, $this->image, 'social-'.Str::lower(Str::random(8)), $publish);

        return $article->publicationEvents()->first();
    }

    private function oauth(string $provider): array
    {
        $response = $this->post('/admin/social/connect/'.$provider, ['confirm' => 'yes'])->assertStatus(303);
        $url = $response->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);

        return $parameters;
    }

    private function assertFailure(string $category, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected social failure.');
        } catch (SocialFailure $error) {
            $this->assertSame($category, $error->getMessage());
        }
    }

    public function test_oauth_state_is_one_use_platform_bound_and_requires_destination_confirmation(): void
    {
        $query = $this->oauth('facebook');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertSame('https://social-news.example.test/admin/social/callback/facebook', $query['redirect_uri']);
        $stored = DB::table('social_oauth_attempts')->first();
        $this->assertNotSame($query['state'], $stored->state_hash);
        $state = $query['state'];
        $this->get('/admin/social/callback/x?state='.$state.'&code=fixture-code')->assertSessionHasErrors('social');
        Http::assertNothingSent();
        $this->get('/admin/social/callback/facebook?state='.$state.'&code=fixture-code')->assertRedirect('/admin/social');
        $this->assertDatabaseCount('social_accounts', 0);
        $this->get('/admin/social')->assertOk()->assertSee('Fixture Facebook Page')->assertDontSee('synthetic-meta-page')->assertDontSee('Unowned Fixture Page');
        $this->postJson('/admin/social/confirm', ['destination' => '4402', 'confirm' => 'yes'])->assertUnprocessable();
        $this->post('/admin/social/confirm', ['destination' => '4401', 'confirm' => 'yes'])->assertRedirect('/admin/social');
        $this->get('/admin/social/callback/facebook?state='.$state.'&code=fixture-code')->assertSessionHasErrors('social');
        $account = SocialAccount::sole();
        $this->assertSame('verified', $account->permission_state);
        $this->assertFalse($account->is_active);
        $this->assertSame('synthetic-meta-page', $account->encrypted_credentials['access_token']);
        $this->assertStringNotContainsString('synthetic-meta-page', $account->getRawOriginal('encrypted_credentials'));
        $this->assertArrayNotHasKey('encrypted_credentials', $account->toArray());
        $this->assertNull(DB::table('social_oauth_attempts')->value('encrypted_destinations'));
    }

    public function test_x_oauth_s256_and_expired_state_rejects_exchange(): void
    {
        $params = $this->oauth('x');
        $this->assertSame('S256', $params['code_challenge_method']);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $params['code_challenge']);
        $this->travel(11)->minutes();
        $this->get('/admin/social/callback/x?state='.$params['state'].'&code=fixture-code')->assertSessionHasErrors('social');
        Http::assertNothingSent();
    }

    public function test_oauth_actor_session_and_denied_consent_are_checked(): void
    {
        $params = $this->oauth('facebook');
        $this->app['session']->driver()->regenerate();
        $this->get('/admin/social/callback/facebook?state='.$params['state'].'&code=fixture-code')->assertSessionHasErrors('social');
        $new = $this->oauth('facebook');
        $url = '/admin/social/callback/facebook?state='.$new['state'];
        $this->get($url.'&error=access_denied')->assertSessionHasErrors('social');
        $this->get($url.'&code=fixture-code')->assertSessionHasErrors('social');
        Http::assertNothingSent();
    }

    public function test_platform_fanout_deduplicates_and_posts_only_after_valid_exact_publication(): void
    {
        $this->settings();
        $this->telegram();
        $this->x();
        $facebook = app(SocialAccounts::class)->link('facebook', ['access_token' => 'synthetic-meta-page'], '4401', $this->owner);
        $this->activate($facebook);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/sendMessage') || str_ends_with($request->url(), '/feed'));
        $this->assertNull($this->event(false));
        $event = $this->event();
        $service = app(SocialDistribution::class);
        $this->assertSame(3, $service->fanOut($event->id));
        $this->assertSame(0, $service->fanOut($event->id));
        foreach (SocialDelivery::all() as $delivery) {
            $job = new DeliverSocialPost($delivery->id);
            $job->handle($service);
            $job->handle($service);
            $delivery->refresh();
            $this->assertSame(Status::Delivered, $delivery->status);
            $this->assertTrue($delivery->is_simulated);
            $this->assertSame(1, $delivery->attempts()->count());
            $this->assertStringContainsString('https://social-news.example.test/news/', $delivery->payload_json['url']);
            $this->assertStringNotContainsString('secret', serialize($job));
        }
        $sent = Http::recorded(fn ($request) => preg_match('~/(sendMessage|feed|tweets)$~', $request->url()));
        $this->assertCount(3, $sent);
        $this->assertSame('social_fanned_out', $event->refresh()->state);
        $this->assertDatabaseCount('publication_events', 1);
    }

    public function test_master_historical_and_disable_after_fanout_gates(): void
    {
        $historical = $this->event();
        $this->settings();
        $account = $this->telegram();
        $service = app(SocialDistribution::class);
        $this->assertSame(0, $service->fanOut($historical->id));
        $this->travel(2)->seconds();
        $event = $this->event();
        $this->assertSame(1, $service->fanOut($event->id));
        $delivery = SocialDelivery::sole();
        $this->activate($account, ['enabled' => false]);
        $service->deliver($delivery->id);
        $this->assertSame(Status::Skipped, $delivery->refresh()->status);
        $this->settings(['enabled' => false]);
        $this->assertSame(0, $service->fanOut($event->id));
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));
    }

    public function test_withdrawal_and_expiry_block_queued_deliveries_without_remote_calls(): void
    {
        $this->settings();
        $this->telegram();
        $event = $this->event();
        $service = app(SocialDistribution::class);
        $service->fanOut($event->id);
        app(ArticleCmsService::class)->action($event->article, 'withdraw', ['revision_id' => $event->revision_id, 'notes' => 'Synthetic withdrawal.'], $this->owner);
        $service->deliver(SocialDelivery::sole()->id);
        $this->assertSame(Status::Skipped, SocialDelivery::sole()->status);
        $next = $this->event();
        $service->fanOut($next->id);
        $next->article->update(['story_expires_at' => now()->subMinute()]);
        $delivery = $next->socialDeliveries()->firstOrFail();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Skipped, $delivery->refresh()->status);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));
    }

    public function test_429_backoff_bounded_retry_and_unknown_never_resend(): void
    {
        $count = 0;
        SocialFixtures::transport(function ($request) use (&$count) {
            if (! str_ends_with($request->url(), '/sendMessage')) {
                return null;
            }

            return ++$count === 1
                ? Http::response(['ok' => false, 'parameters' => ['retry_after' => 75]], 429)
                : Http::response(['untrusted' => 'never store raw body'], 502);
        });
        $this->settings();
        $this->telegram();
        $service = app(SocialDistribution::class);
        $service->fanOut($this->event()->id);
        $delivery = SocialDelivery::sole();
        $service->deliver($delivery->id);
        $this->assertSame(Status::RetryWait, $delivery->refresh()->status);
        $this->assertTrue($delivery->next_retry_at->isFuture());
        $service->deliver($delivery->id);
        $this->assertSame(1, $count);
        $this->travel(76)->seconds();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Unknown, $delivery->refresh()->status);
        $service->deliver($delivery->id);
        $this->assertFailure('only_due_rate_limited_attempts_can_retry', fn () => $service->operate($delivery->id, 'retry', $this->owner));
        $service->operate($delivery->id, 'reconcile', $this->owner, null, 'Provider receipt remains unconfirmed.');
        $this->assertSame(Status::Unknown, $delivery->refresh()->status);
        $this->assertSame(2, $count);
        $this->assertStringNotContainsString('never store raw body', $delivery->attempts()->get()->toJson());
    }

    public function test_recovery_marks_sending_unknown_and_does_not_retry(): void
    {
        $this->settings();
        $this->telegram();
        $service = app(SocialDistribution::class);
        $service->fanOut($this->event()->id);
        $delivery = SocialDelivery::sole();
        $delivery->update(['status' => Status::Sending, 'attempt_count' => 1, 'attempt_started_at' => now()->subMinutes(4)]);
        $this->assertSame(1, $service->tick()['recovered']);
        $this->assertSame(Status::Unknown, $delivery->refresh()->status);
        $this->assertSame(1, $delivery->attempts()->count());
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));
    }

    public function test_account_refresh_replaces_encrypted_grant_and_revocation_disables_destination(): void
    {
        $account = $this->x();
        $account->update(['credential_expires_at' => now()->subSecond()]);
        $this->settings();
        $service = app(SocialDistribution::class);
        $service->fanOut($this->event()->id);
        $service->deliver(SocialDelivery::sole()->id);
        $this->assertSame(Status::Delivered, SocialDelivery::sole()->status);
        $this->assertTrue($account->refresh()->credential_expires_at->isFuture());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/2/oauth2/token') && $request['grant_type'] === 'refresh_token');
        $account->update(['refresh_started_at' => now()]);
        $this->assertFailure('refresh_unavailable', fn () => app(SocialAccounts::class)->refresh($account->id, $account->authorization_version, $this->owner));
        $account->update(['refresh_started_at' => null]);
        app(SocialAccounts::class)->disconnect($account->id, $account->authorization_version, true, $this->owner);
        $this->assertSame('revoked', $account->refresh()->permission_state);
        $this->assertFalse($account->is_active);
        $this->assertNull($account->encrypted_credentials);
        $this->assertDatabaseCount('social_deliveries', 1);
    }

    public function test_required_media_without_public_manifest_is_skipped(): void
    {
        $this->settings();
        $this->activate($this->telegram(false), ['image' => true]);
        app(SocialDistribution::class)->fanOut($this->event()->id);
        $delivery = SocialDelivery::sole();
        $this->assertSame(Status::Skipped, $delivery->status);
        $this->assertSame('approved_public_image_unavailable', $delivery->last_error_redacted);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendPhoto'));
    }

    public function test_verified_public_photo_is_sent_and_private_media_is_excluded(): void
    {
        config(['media.public_disk' => 'public', 'filesystems.disks.public.url' => 'https://images.example.test']);
        Storage::disk('public')->put('media/social-photo.jpg', 'synthetic image bytes');
        $this->image->update(['variants_json' => [
            'width' => 1200, 'fallback' => 'jpg', 'files' => [[
                'disk' => 'public', 'key' => 'media/social-photo.jpg',
                'width' => 1200, 'height' => 630, 'format' => 'jpg', 'bytes' => 46800,
            ]],
        ]]);
        $this->settings();
        $this->activate($this->telegram(false), ['image' => true]);
        $service = app(SocialDistribution::class);
        $event = $this->event();
        $service->fanOut($event->id);
        $delivery = $event->socialDeliveries()->sole();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendPhoto')
            && $request['photo'] === 'https://images.example.test/media/social-photo.jpg' && $request['allow_paid_broadcast'] === false);
        $this->assertNull(PublicMediaPresenter::publicUrl($this->image->forceFill(['visibility' => 'private'])));
    }

    public function test_reverification_detects_permission_loss_and_blocks_pending_send(): void
    {
        $this->settings();
        $account = $this->telegram();
        $service = app(SocialDistribution::class);
        $service->fanOut($this->event()->id);
        SocialFixtures::transport(fn ($request) => str_ends_with($request->url(), '/getChatMember')
            ? Http::response(['ok' => true, 'result' => ['status' => 'administrator', 'can_post_messages' => false, 'user' => ['id' => 12345678]]])
            : null);
        $this->assertFailure('telegram_post_permission_missing', fn () => app(SocialAccounts::class)->reverify($account->id, $account->authorization_version, $this->owner));
        $this->assertFalse($account->refresh()->is_active);
        $this->assertSame('reconnect_required', $account->permission_state);
        $service->deliver(SocialDelivery::sole()->id);
        $this->assertSame(Status::Skipped, SocialDelivery::sole()->status);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));
    }

    public function test_x_reconciliation_requires_exact_remote_author_payload_and_time(): void
    {
        $referenceAuthor = '1111';
        SocialFixtures::transport(function ($request) use (&$referenceAuthor) {
            if (str_ends_with($request->url(), '/2/tweets')) {
                return Http::response(['data' => []], 201);
            }
            if (str_contains($request->url(), '/2/tweets/333241')) {
                $delivery = SocialDelivery::sole();

                return Http::response(['data' => [
                    'id' => '333241', 'author_id' => $referenceAuthor, 'created_at' => $delivery->attempt_started_at->toISOString(),
                    'text' => $delivery->payload_json['text']."\nhttps://t.co/Fixture",
                    'entities' => ['urls' => [['url' => 'https://t.co/Fixture', 'expanded_url' => $delivery->payload_json['url']]]],
                ]]);
            }

            return null;
        });
        $this->settings();
        $this->x();
        $service = app(SocialDistribution::class);
        $service->fanOut($this->event()->id);
        $delivery = SocialDelivery::sole();
        $service->deliver($delivery->id);
        $this->assertSame(Status::Unknown, $delivery->refresh()->status);
        $this->assertFailure('remote_post_not_verified', fn () => $service->operate($delivery->id, 'reconcile', $this->owner, '333241', 'Checked known receipt.'));
        $referenceAuthor = '8822';
        $service->operate($delivery->id, 'reconcile', $this->owner, '333241', 'Checked known receipt.');
        $this->assertSame(Status::Delivered, $delivery->refresh()->status);
        $this->assertSame('333241', $delivery->remote_post_id);
        $this->assertCount(1, Http::recorded(fn ($request) => str_ends_with($request->url(), '/2/tweets')));
    }

    public function test_posting_window_and_daily_budget_park_due_rows(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(14, 0));
        $this->settings(['window_start' => '22:00', 'window_end' => '02:00', 'daily_limit' => 1, 'account_daily_limit' => 1]);
        $this->telegram();
        $service = app(SocialDistribution::class);
        $first = $this->event();
        $second = $this->event();
        $service->fanOut($first->id);
        $service->fanOut($second->id);
        $firstDelivery = $first->socialDeliveries()->sole();
        $secondDelivery = $second->socialDeliveries()->sole();
        $service->deliver($firstDelivery->id);
        $this->assertSame(Status::Queued, $firstDelivery->refresh()->status);
        $this->travel(2)->hours();
        $service->deliver($firstDelivery->id);
        $service->deliver($secondDelivery->id);
        $this->assertSame(Status::Delivered, $firstDelivery->refresh()->status);
        $this->assertSame(Status::Queued, $secondDelivery->refresh()->status);
        $this->assertTrue($secondDelivery->next_retry_at->isFuture());
        $this->assertCount(1, Http::recorded(fn ($request) => str_ends_with($request->url(), '/sendMessage')));
    }

    public function test_bengali_payload_and_corrected_revision_never_rebroadcast_the_first_event(): void
    {
        $this->settings(['locales' => ['en', 'bn']]);
        $this->activate($this->telegram(false), ['locale' => 'bn']);
        $article = SocialFixtures::article($this->owner, $this->category, $this->image, 'synthetic-social-locales', false);
        $cms = app(ArticleCmsService::class);
        $copy = $cms->workingCopy($article);
        $data = [
            'locale' => 'bn', 'headline' => 'পরীক্ষার বাংলা সংবাদ', 'slug' => 'পরীক্ষার-বাংলা-সংবাদ',
            'summary' => 'প্রকাশিত বাংলা সারাংশ।', 'body' => '<p>এটি একটি বিচ্ছিন্ন পরীক্ষার সংবাদ।</p>',
            'sources' => $copy['sources'], 'revision_id' => $article->current_revision_id,
        ] + $copy['article'] + $copy['translations']['en'];
        $article = $cms->save($article, $data, $this->owner);
        foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
            $article = $cms->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Isolated editorial review.'], $this->owner);
        }
        $this->get('/news/'.rawurlencode($data['slug']).'?locale=bn')->assertOk()->assertSee($data['headline']);
        $event = $article->publicationEvents()->sole();
        $service = app(SocialDistribution::class);
        $this->assertSame(1, $service->fanOut($event->id));
        $delivery = $event->socialDeliveries()->sole();
        $this->assertSame('bn', $delivery->payload_json['locale']);
        $this->assertStringStartsWith($data['headline'], $delivery->payload_json['text']);
        $this->assertStringEndsWith('?locale=bn', $delivery->payload_json['url']);
        $article = $cms->save($article, array_replace($data, [
            'revision_id' => $article->current_revision_id, 'summary' => 'সংশোধিত বাংলা সারাংশ।', 'correction_reason' => 'Synthetic factual correction.',
        ]), $this->owner);
        foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
            $article = $cms->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Isolated correction review.'], $this->owner);
        }
        $this->assertSame($event->id, $article->publicationEvents()->sole()->id);
        $this->assertSame(0, $service->fanOut($event->id));
        $service->deliver($delivery->id);
        $this->assertSame(Status::Skipped, $delivery->refresh()->status);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));
    }

    public function test_transport_gates_rbac_and_public_profile_secret_rejection(): void
    {
        config(['social.allow_test_transport' => false]);
        $this->assertFalse(app(SocialTransport::class)->enabled('telegram'));
        $this->postJson('/admin/social/telegram', ['bot_token' => SocialFixtures::TELEGRAM_TOKEN, 'destination' => '@fixture_news', 'confirm' => 'yes'])->assertUnprocessable();
        Http::assertNothingSent();
        $this->assertFalse(PublicSocialProfile::valid('https://discord.com/api/webhooks/111/secret'));
        $this->assertFalse(PublicSocialProfile::valid('https://t.me/fixture_news?token=secret'));
        $this->assertTrue(PublicSocialProfile::valid('https://x.com/fixture_news'));
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::where('key', 'editor')->firstOrFail());
        $this->actingAs($staff);
        $this->withSession(['password_hash_web' => $staff->getAuthPassword()])
            ->withCookie(config('session.cookie'), session()->getId())->withCredentials();
        $this->postJson('/admin/social/connect/facebook', ['confirm' => 'yes'])->assertForbidden();
    }
}
