<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\Category;
use App\Models\Locale;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiEngine;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class NewsEditorWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private array $reply = [];

    private bool $timeout = false;

    private int $httpStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
        $this->category = Category::factory()->create(['is_active' => true]);
        $this->actingAs($this->owner);
        config(['ai.allow_test_transport' => true]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $this->assertSame('api.openai.com', parse_url($request->url(), PHP_URL_HOST));
            if ($this->timeout) {
                throw new ConnectionException('Fixture timeout.');
            }
            if (str_ends_with($request->url(), '/images/generations')) {
                $canvas = imagecreatetruecolor(1024, 1024);
                ob_start();
                imagepng($canvas);
                $encoded = base64_encode(ob_get_clean());

                return Http::response(['data' => [['b64_json' => $encoded]]]);
            }

            return Http::response([
                'model' => 'fixture-model', 'status' => 'completed',
                'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => json_encode($this->reply, JSON_THROW_ON_ERROR)]]]],
            ], $this->httpStatus);
        });
    }

    public function test_generates_a_news_draft_once_and_rejects_invalid_type_evidence_model_and_token_reuse(): void
    {
        $provider = $this->verified();
        $this->get(route('admin.news-editor.create'))->assertOk()->assertSee('Generate News');
        $data = $this->base($provider) + [
            'topic' => 'Harbor meeting',
            'content_type' => 'news',
            'length' => 'brief',
            'custom_prompt' => 'Use a neutral opening.',
            'category_id' => (string) $this->category->id,
            'sources' => [$this->source()],
        ];
        $this->reply = [
            'result_status' => 'draft', 'headline' => 'Harbor meeting', 'summary' => 'The harbor board met.',
            'article_body' => 'The harbor board met in public.', 'language' => 'en', 'category_reference' => $this->category->id,
            'source_references' => ['S1'], 'claims' => [['claim' => 'The harbor board met.', 'source_references' => ['S1']]],
            'unresolved_claims' => [], 'meta_title' => 'Harbor meeting', 'meta_description' => 'The harbor board met.', 'editorial_notes' => ['Review the source.'],
        ];
        $url = route('admin.news-editor.operate', 'draft');
        $this->postJson($url, array_replace($data, ['content_type' => 'blog']))->assertUnprocessable()->assertJsonValidationErrors('content_type');
        $this->postJson($url, array_replace($data, ['model' => 'unverified-model']))->assertUnprocessable()->assertJsonValidationErrors('model');
        $this->postJson($url, array_replace($data, ['sources' => [array_replace($this->source(), ['url' => 'https://127.0.0.1/wiki'])]]))->assertUnprocessable()->assertJsonValidationErrors('sources.0.url');
        $run = $this->postJson($url, $data)->assertOk()->assertJsonPath('status', 'completed')->json();
        $this->postJson($url, $data)->assertOk()->assertJsonPath('run_id', $run['run_id']);
        $this->postJson($url, array_replace($data, ['topic' => 'Another story']))->assertConflict();
        $this->assertSame(1, AiRun::where('task', 'draft')->count());
        $this->postJson($run['save_url'], [])->assertOk()->assertJsonStructure(['editor_url']);
        $this->postJson($run['save_url'], [])->assertOk();
        $article = Article::where('author_id', $this->owner->id)->sole();
        $this->assertSame('draft', $article->status->value);
        $this->assertSame('news', $article->content_type->value);
        $this->assertTrue($article->is_ai_assisted);
        $this->get(route('news.show', $article->translations->first()->slug))->assertNotFound();
        $this->get(route('admin.articles.index'))->assertOk()->assertSee('Harbor meeting');

        $previous = $this->owner;
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
        $this->actingAs($this->owner)->getJson($run['status_url'])->assertNotFound();
        $this->assertNotSame($previous->id, $this->owner->id);
        $this->getJson(route('admin.ai.runs.show', $run['run_id']))->assertNotFound();
        $this->postJson(route('admin.ai.runs.cancel', $run['run_id']), ['confirm' => 'yes'])->assertNotFound();
    }

    public function test_proposes_revisions_and_translations_and_reuses_exact_editorial_checks(): void
    {
        $provider = $this->verified();
        Locale::where('code', 'bn')->update(['is_active' => true]);
        $article = $this->article();
        $binding = ['article_id' => $article->id, 'revision_id' => $article->current_revision_id];
        $data = array_replace($this->base($provider), $binding) + ['headline' => 'Harbor meeting', 'summary' => 'Board met.', 'body' => '<p>The harbor board met in public.</p>'];
        $this->reply = ['headline' => 'Harbor board meets'];
        $proposal = $this->postJson(route('admin.news-editor.operate', 'rewrite'), $data + ['scope' => 'headline'])
            ->assertOk()->assertJsonPath('result.proposal.headline', 'Harbor board meets')->json();
        $article->refresh();
        $this->assertSame('Harbor meeting', $article->translations->sole()->headline);
        $this->put(route('admin.articles.update', $article), $this->articleData() + $binding + ['editor_ai_run_id' => $proposal['run_id']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $article->refresh();
        $this->assertSame($proposal['run_id'], $article->currentRevision->snapshot_json['translations']['en']['ai_editor_proposal']['run_id']);
        $this->assertSame('pending', $article->verification_status->value);
        $this->putJson(route('admin.articles.update', $article), $this->articleData() + ['revision_id' => $article->current_revision_id, 'editor_ai_run_id' => $proposal['run_id']])
            ->assertUnprocessable()->assertJsonValidationErrors('editor_ai_run_id');

        $this->reply = ['headline' => 'বন্দর সভা', 'summary' => 'বোর্ডের সভা হয়েছে।', 'body' => 'বোর্ড প্রকাশ্যে সভা করেছে।'];
        $data['revision_id'] = $article->current_revision_id;
        $data['request_token'] = (string) Str::uuid();
        $translation = $this->postJson(route('admin.news-editor.operate', 'translate'), $data + ['target_locale' => 'bn'])
            ->assertOk()->assertJsonPath('target_locale', 'bn')->json();
        $values = array_replace($this->articleData(), $this->reply, ['locale' => 'bn', 'slug' => 'বন্দর-সভা']);
        $this->put(route('admin.articles.update', $article), $values + ['revision_id' => $article->current_revision_id, 'editor_ai_run_id' => $translation['run_id']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('বন্দর সভা', $article->translations()->where('locale', 'bn')->sole()->headline);
        $this->assertSame('Harbor meeting', $article->translations()->where('locale', 'en')->sole()->headline);

        $report = ['locale' => 'en', 'revision_id' => 0, 'headline' => 'Harbor meeting', 'body' => 'The harbor board met in public. The board spent 800 dollars.', 'sources' => [$this->source()]];
        $this->postJson(route('admin.news-editor.operate', 'fact_check'), $report)
            ->assertOk()->assertJsonPath('authority', 'advisory_only')->assertJsonPath('claims.2.decision', 'blocked');
        $this->postJson(route('admin.news-editor.operate', 'duplicates'), $report)
            ->assertOk()->assertJsonPath('matches.0.article_id', $article->id);
        $this->postJson(route('admin.news-editor.operate', 'auto_meta'), $report)
            ->assertOk()->assertJsonPath('proposal.slug', 'harbor-meeting');
    }

    public function test_supports_private_images_and_reports_timeout_quota_cancellation_and_disconnect(): void
    {
        $provider = $this->verified();
        config(['media.allow_local_test_storage' => true, 'filesystems.disks.r2.driver' => 'local']);
        Storage::fake('r2');
        $imageData = $this->base($provider) + [
            'image_prompt' => 'Abstract harbor illustration', 'ratio' => '1:1', 'image_model' => config('ai.image_model'),
            'alt_text' => 'An illustrated harbor', 'caption' => 'AI-generated editorial illustration',
        ];
        $url = route('admin.news-editor.operate', 'image');
        $image = $this->postJson($url, $imageData)->assertOk()->assertJsonPath('status', 'completed')->json('result');
        $media = Media::findOrFail($image['media_id']);
        $this->assertSame('private', $media->visibility->value);
        $this->assertSame('pending', $media->rights_status->value);
        $this->assertTrue($media->variants_json['ai_illustration']['simulated']);
        $this->get($image['preview_url'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->postJson($url, $imageData)->assertOk()->assertJsonPath('result.media_id', $media->id);
        $this->assertSame(1, Media::where('uploaded_by', $this->owner->id)->count());
        $this->put(route('admin.media.update', $media), ['version' => $media->lock_version, 'alt_text' => 'An illustrated harbor', 'rights_status' => 'cleared', 'rights_source' => 'Fixture'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('admin.media.action', [$media, 'release']), ['version' => $media->refresh()->lock_version, 'confirm' => 'yes'])
            ->assertUnprocessable();
        $this->assertSame('private', $media->refresh()->visibility->value);

        $rewrite = route('admin.news-editor.operate', 'rewrite');
        $this->timeout = true;
        $this->postJson($rewrite, $this->base($provider) + ['headline' => 'Harbor meeting', 'scope' => 'headline'])
            ->assertOk()->assertJsonPath('status', 'failed')->assertJson(fn ($json) => $json->where('error', fn ($value) => str_contains($value, 'TIMEOUT'))->etc());
        $this->timeout = false;
        $this->httpStatus = 429;
        $this->reply = ['error' => ['code' => 'insufficient_quota']];
        $quota = $this->postJson($rewrite, $this->base($provider) + ['headline' => 'Harbor meeting', 'scope' => 'headline'])
            ->assertOk()->assertJsonPath('status', 'failed')->json();
        $this->assertContains($quota['error'], ['QUOTA EXCEEDED', 'RATE LIMITED']);
        Queue::fake();
        $queued = $this->postJson($rewrite, $this->base($provider) + ['headline' => 'Harbor meeting', 'scope' => 'headline'])
            ->assertOk()->assertJsonPath('status', 'queued')->json();
        $this->postJson($queued['cancel_url'], [])->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson($queued['cancel_url'], [])->assertConflict();

        $this->post(route('admin.ai.providers.defaults'), ['defaults' => ['rewrite' => $provider->id]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($provider->id, app(ProviderConfiguration::class)->defaults()['rewrite']['id']);
        $this->post(route('admin.ai.providers.action', [$provider, 'disconnect']), [
            'version' => $provider->lock_version, 'confirm' => 'yes', 'request_token' => (string) Str::uuid(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($provider->refresh()->getRawOriginal('encrypted_credentials'));
        $this->assertFalse($provider->is_active);
    }

    public function test_follow_us_validates_platform_and_persists_order_and_visibility(): void
    {
        $url = route('admin.settings.footer.follow-us.store');
        $profile = ['platform' => 'x', 'external_url' => 'https://x.com/HarborDesk', 'label' => 'Follow Harbor Desk on X', 'locale' => 'en', 'sort_order' => 2, 'is_enabled' => 1, 'open_in_new_tab' => 1];
        $this->get(route('admin.settings.footer.follow-us'))->assertOk();
        $this->postJson($url, array_replace($profile, ['platform' => 'facebook']))->assertUnprocessable()->assertJsonValidationErrors('platform');
        $this->postJson($url, array_replace($profile, ['external_url' => 'https://account@x.com/HarborDesk']))->assertUnprocessable()->assertJsonValidationErrors('platform');
        $this->post($url, $profile)->assertRedirect(route('admin.settings.footer.follow-us'));
        $row = NavigationItem::where('menu_group', 'social')->where('url', $profile['external_url'])->sole();
        $this->get('/')->assertOk()->assertSee('aria-label="'.$profile['label'].'"', false);
        $this->put(route('admin.settings.footer.follow-us.update', $row), array_replace($profile, ['is_enabled' => 0, 'sort_order' => 12]))->assertRedirect();
        $this->assertSame(12, $row->refresh()->sort_order);
        $this->get('/')->assertDontSee($profile['external_url'], false);
        $this->delete(route('admin.settings.footer.follow-us.destroy', $row), ['confirm' => 'delete'])->assertRedirect();
        $this->assertDatabaseMissing('navigation_items', ['id' => $row->id]);
    }

    private function verified(): AiProvider
    {
        $provider = app(ProviderConfiguration::class)->save(null, [
            'provider_key' => 'openai', 'display_name' => 'Fixture AI', 'endpoint' => config('ai.providers.openai.endpoint'),
            'api_key' => 'synthetic-test-key', 'model_identifier' => 'fixture-model', 'is_active' => true,
            'daily_quota_limit' => 40, 'timeout_seconds' => 5, 'max_output_tokens' => 2000, 'daily_token_limit' => 500000,
            'structured_output' => false, 'max_concurrent' => 1,
        ], $this->owner);
        $this->reply = ['ok' => true];
        $engine = app(AiEngine::class);
        $run = $engine->reserve($provider, ['request_token' => (string) Str::uuid()], $this->owner, 'connection');
        $engine->execute($run->id);
        $this->assertSame('completed', $run->refresh()->status);

        return $provider->refresh();
    }

    private function base(AiProvider $provider): array
    {
        return [
            'provider_id' => $provider->id, 'model' => $provider->model_identifier, 'locale' => 'en',
            'request_token' => (string) Str::uuid(), 'confirm' => 'yes', 'revision_id' => 0,
        ];
    }

    private function source(): array
    {
        return ['url' => 'https://example.test/harbor', 'publisher_name' => 'Harbor Desk',
            'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'The harbor board met in public.'];
    }

    private function articleData(): array
    {
        return [
            'author_id' => $this->owner->id, 'category_id' => $this->category->id, 'content_type' => 'news', 'locale' => 'en',
            'headline' => 'Harbor meeting', 'slug' => 'harbor-meeting', 'summary' => 'Board met.', 'body' => '<p>The harbor board met in public.</p>',
            'is_featured' => false, 'is_story' => false, 'robots_index' => true, 'sources' => [$this->source() + ['source_type' => 'official']],
        ];
    }

    private function article(): Article
    {
        return app(ArticleCmsService::class)->save(null, $this->articleData() + ['revision_id' => 0], $this->owner);
    }
}
