<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_runs', function (Blueprint $t): void {
            $t->id();
            $t->char('run_key', 64)->unique();
            $t->uuid('request_token');
            $t->string('mode', 24);
            $t->string('state', 32)->default('queued')->index();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $t->string('locale', 16);
            $t->json('configuration_json');
            $t->char('configuration_hash', 64);
            $t->foreignId('research_request_id')->nullable()->constrained('research_requests')->restrictOnDelete();
            $t->char('research_fingerprint', 64)->nullable();
            $t->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->restrictOnDelete();
            $t->foreignId('article_id')->nullable()->constrained('articles')->restrictOnDelete();
            $t->foreignId('expected_revision_id')->nullable()->constrained('article_revisions')->restrictOnDelete();
            $t->char('revision_hash', 64)->nullable();
            $t->timestamp('due_at')->nullable()->index();
            $t->string('resume_state', 32)->nullable();
            $t->string('error_category', 120)->nullable();
            $t->json('history_json');
            $t->unsignedInteger('lock_version')->default(1);
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('retention_cases', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $t->foreignId('article_revision_id')->unique()->constrained('article_revisions')->restrictOnDelete();
            $t->foreignId('classified_by')->constrained('users')->restrictOnDelete();
            $t->string('origin', 32);
            $t->text('classification_notes');
            $t->string('state', 24)->default('classified');
            $t->unsignedInteger('lock_version')->default(1);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_cases');
        Schema::dropIfExists('automation_runs');
    }
};
