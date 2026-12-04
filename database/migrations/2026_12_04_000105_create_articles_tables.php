<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->string('content_type', 16)->default('news');
            $table->string('status', 32)->default('draft');
            $table->string('verification_status', 32)->default('pending');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_story')->default(false);
            $table->timestamp('story_expires_at')->nullable();
            $table->boolean('is_ai_assisted')->default(false);
            $table->string('ai_disclosure_label', 120)->nullable();
            $table->date('event_date')->nullable();
            $table->timestamp('event_occurred_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('last_significant_corrected_at')->nullable();
            $table->text('correction_reason')->nullable();
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status', 'published_at']);
            $table->index(['content_type', 'status', 'published_at']);
            $table->index(['status', 'scheduled_at']);
            $table->index(['is_story', 'status', 'published_at']);
            $table->index(['is_featured', 'status', 'published_at']);
        });

        Schema::create('article_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->unsignedInteger('revision_no');
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot_json');
            $table->string('verification_status', 32)->default('pending');
            $table->json('verification_report_json')->nullable();
            $table->boolean('is_significant_correction')->default(false);
            $table->text('correction_note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['article_id', 'revision_no']);
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->foreign('current_revision_id')
                ->references('id')
                ->on('article_revisions')
                ->nullOnDelete();
        });

        Schema::create('article_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->string('locale', 16);
            $table->string('slug', 190);
            $table->string('headline', 255);
            $table->text('summary')->nullable();
            $table->longText('body');
            $table->string('seo_title', 255)->nullable();
            $table->text('seo_description')->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->text('og_description')->nullable();
            $table->foreignId('og_image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('robots_index')->default(true);
            $table->string('verification_status', 32)->default('pending');
            $table->timestamp('published_snapshot_at')->nullable();
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['article_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('article_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('article_revisions')->nullOnDelete();
            $table->string('url', 1000);
            $table->char('normalized_url_hash', 64)->index();
            $table->string('publisher_name', 190);
            $table->string('source_type', 32)->default('secondary');
            $table->timestamp('source_published_at')->nullable();
            $table->timestamp('retrieved_at');
            $table->text('evidence_excerpt')->nullable();
            $table->char('content_fingerprint', 64)->nullable()->index();
            $table->string('verification_status', 32)->default('pending')->index();
            $table->text('verification_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('article_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->string('role', 32)->default('inline');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('caption_override')->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'media_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_media');
        Schema::dropIfExists('article_sources');
        Schema::dropIfExists('article_translations');

        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['current_revision_id']);
        });

        Schema::dropIfExists('article_revisions');
        Schema::dropIfExists('articles');
    }
};
