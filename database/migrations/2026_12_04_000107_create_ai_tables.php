<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('provider_key', 64)->unique();
            $table->string('display_name', 120);
            $table->string('model_identifier', 120)->nullable();
            $table->text('encrypted_credentials')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('daily_quota_limit')->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(30);
            $table->string('schedule_cron', 64)->nullable();
            $table->json('settings_json')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_provider_id')->constrained('ai_providers')->restrictOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('run_key', 120)->unique();
            $table->string('locale', 16)->nullable();
            $table->string('status', 32)->default('queued');
            $table->char('source_reference_hash', 64)->nullable();
            $table->string('prompt_version', 32)->nullable();
            $table->json('usage_json')->nullable();
            $table->string('error_category', 64)->nullable();
            $table->text('error_message_redacted')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_providers');
    }
};
