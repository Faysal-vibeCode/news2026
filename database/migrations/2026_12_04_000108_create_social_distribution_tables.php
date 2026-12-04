<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->foreignId('revision_id')->constrained('article_revisions')->restrictOnDelete();
            $table->string('event_key', 120)->unique();
            $table->string('event_type', 32)->default('publish');
            $table->string('state', 32)->default('pending');
            $table->char('correlation_id', 36)->nullable()->index();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();

            $table->index(['state', 'created_at']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32);
            $table->string('account_name', 120);
            $table->string('remote_account_key', 190);
            $table->text('encrypted_credentials')->nullable();
            $table->json('permissions_json')->nullable();
            $table->string('permission_state', 32)->default('pending');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['platform', 'remote_account_key']);
        });

        Schema::create('social_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_event_id')->constrained('publication_events')->restrictOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->restrictOnDelete();
            $table->string('status', 32)->default('pending');
            $table->string('remote_post_id', 190)->nullable();
            $table->string('remote_post_url', 500)->nullable();
            $table->char('payload_hash', 64);
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('last_error_redacted')->nullable();
            $table->timestamps();

            $table->unique(['publication_event_id', 'social_account_id'], 'social_deliv_event_account_uq');
            $table->index(['status', 'next_retry_at']);
        });

        Schema::create('social_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_delivery_id')->constrained('social_deliveries')->restrictOnDelete();
            $table->unsignedInteger('attempt_no');
            $table->string('result_category', 32);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('redacted_response')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['social_delivery_id', 'attempt_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_attempts');
        Schema::dropIfExists('social_deliveries');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('publication_events');
    }
};
