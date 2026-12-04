<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('route_key', 100)->unique();
            $table->string('template_key', 64);
            $table->string('page_group', 32)->default('public')->index();
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_system_mandatory')->default(false);
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->timestamps();
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->restrictOnDelete();
            $table->unsignedInteger('revision_no');
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('config_snapshot_json');
            $table->string('change_note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['page_id', 'revision_no']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->foreign('current_revision_id')
                ->references('id')
                ->on('page_revisions')
                ->nullOnDelete();
        });

        Schema::create('page_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->restrictOnDelete();
            $table->string('locale', 16);
            $table->string('title', 255);
            $table->string('slug', 190)->nullable();
            $table->longText('body_sanitized')->nullable();
            $table->string('seo_title', 255)->nullable();
            $table->text('seo_description')->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('robots_directive', 64)->default('index,follow');
            $table->timestamp('effective_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['page_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('section_key', 64);
            $table->string('locale', 16)->nullable();
            $table->string('locale_scope', 16)->default('global');
            $table->json('settings_json')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['page_id', 'section_key', 'locale_scope']);
            $table->index(['page_id', 'is_enabled', 'sort_order']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120);
            $table->string('group', 48)->default('general')->index();
            $table->string('locale', 16)->nullable();
            $table->string('scope_key', 16)->default('global');
            $table->string('value_type', 24)->default('string');
            $table->longText('value')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->boolean('is_sensitive')->default(false);
            $table->string('validation_rule', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['key', 'scope_key']);
        });

        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('menu_group', 32);
            $table->string('locale', 16);
            $table->string('label', 120);
            $table->string('route_key', 100)->nullable();
            $table->string('url', 500)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['menu_group', 'locale', 'is_enabled', 'sort_order'], 'nav_group_locale_enabled_sort_idx');
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 16);
            $table->string('old_path', 190);
            $table->string('destination_path', 500);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(['locale', 'old_path']);
            $table->index(['locale', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('navigation_items');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('page_sections');
        Schema::dropIfExists('page_translations');

        Schema::table('pages', function (Blueprint $table) {
            $table->dropForeign(['current_revision_id']);
        });

        Schema::dropIfExists('page_revisions');
        Schema::dropIfExists('pages');
    }
};
