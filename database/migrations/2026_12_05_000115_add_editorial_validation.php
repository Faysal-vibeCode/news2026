<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('research_sources', fn (Blueprint $t) => $t->json('credibility_json')->nullable());
        Schema::table('research_requests', fn (Blueprint $t) => $t->json('editorial_context')->nullable());
        Schema::table('ai_runs', function (Blueprint $t): void {
            $t->json('validation_json')->nullable();
            $t->foreignId('article_revision_id')->nullable()->constrained('article_revisions')->restrictOnDelete();
        });
        Schema::table('automation_runs', function (Blueprint $t): void {
            $t->foreignId('primary_review_run_id')->nullable()->constrained('ai_runs')->restrictOnDelete();
            $t->foreignId('secondary_review_run_id')->nullable()->constrained('ai_runs')->restrictOnDelete();
        });
        Schema::create('editorial_checks', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $t->foreignId('article_revision_id')->unique()->constrained('article_revisions')->restrictOnDelete();
            $t->char('content_hash', 64)->index();
            $t->json('report_json');
            $t->json('assessments_json')->nullable();
            $t->json('advisory_json')->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('risk_reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('review_notes')->nullable();
            $t->text('risk_notes')->nullable();
            $t->string('status', 24)->default('needs_review');
            $t->unsignedInteger('lock_version')->default(1);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_checks');
        Schema::table('automation_runs', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('secondary_review_run_id');
            $t->dropConstrainedForeignId('primary_review_run_id');
        });
        Schema::table('ai_runs', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('article_revision_id');
            $t->dropColumn('validation_json');
        });
        Schema::table('research_requests', fn (Blueprint $t) => $t->dropColumn('editorial_context'));
        Schema::table('research_sources', fn (Blueprint $t) => $t->dropColumn('credibility_json'));
    }
};
