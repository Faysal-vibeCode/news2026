<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_sources', function (Blueprint $t): void {
            $t->id();
            $t->string('name', 120);
            $t->string('host', 190);
            $t->string('feed_url', 1000);
            $t->char('url_hash', 64)->unique();
            $t->string('source_type', 16);
            $t->string('ownership_group', 120);
            $t->text('rights_notes');
            $t->boolean('is_active')->default(false);
            $t->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at');
            $t->unsignedInteger('lock_version')->default(1);
            $t->date('quota_date')->nullable();
            $t->unsignedInteger('reserved_requests')->default(0);
            $t->timestamps();
        });
        Schema::create('research_requests', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->char('request_key', 64)->unique();
            $t->string('topic', 500);
            $t->string('locale', 16);
            $t->string('status', 24)->default('queued')->index();
            $t->string('decision', 32)->default('insufficient_evidence');
            $t->json('source_snapshot');
            $t->json('report_json')->nullable();
            $t->unsignedInteger('lock_version')->default(1);
            $t->string('error_category', 100)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('research_evidence', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('research_request_id')->constrained('research_requests')->restrictOnDelete();
            $t->foreignId('research_source_id')->constrained('research_sources')->restrictOnDelete();
            $t->string('url', 1000);
            $t->char('url_hash', 64);
            $t->string('title', 500);
            $t->text('excerpt');
            $t->char('content_hash', 64);
            $t->char('story_hash', 64)->index();
            $t->timestamp('published_at')->nullable();
            $t->timestamp('updated_source_at')->nullable();
            $t->timestamp('retrieved_at');
            $t->json('provenance_json');
            $t->json('flags_json');
            $t->unique(['research_request_id', 'url_hash']);
            $t->timestamps();
        });
        Schema::create('research_claims', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('research_request_id')->constrained('research_requests')->restrictOnDelete();
            $t->string('claim_text', 1000);
            $t->boolean('is_active')->default(true);
            $t->timestamp('event_at')->nullable();
            $t->boolean('event_date_confirmed')->default(false);
            $t->text('review_notes');
            $t->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('research_claim_evidence', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('research_claim_id')->constrained('research_claims')->cascadeOnDelete();
            $t->foreignId('research_evidence_id')->constrained('research_evidence')->restrictOnDelete();
            $t->string('stance', 16);
            $t->text('quote');
            $t->unique(['research_claim_id', 'research_evidence_id'], 'research_claim_evidence_pair_unique');
        });
        Schema::table('ai_runs', function (Blueprint $t): void {
            $t->foreignId('research_request_id')->nullable()->constrained('research_requests')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ai_runs', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('research_request_id');
        });
        foreach (['research_claim_evidence', 'research_claims', 'research_evidence', 'research_requests', 'research_sources'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
