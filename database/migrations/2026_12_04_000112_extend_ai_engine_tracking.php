<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_providers', function (Blueprint $table): void {
            $table->unsignedInteger('lock_version')->default(1);
        });
        Schema::table('ai_runs', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('task', 24)->default('draft');
            $table->string('model_identifier', 120)->nullable();
            $table->longText('request_payload')->nullable();
            $table->json('result_json')->nullable();
            $table->unsignedInteger('reserved_tokens')->default(0);
            $table->index(['ai_provider_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('ai_runs', 'ai_runs_ai_provider_id_foreign')) {
            Schema::table('ai_runs', fn (Blueprint $table) => $table->index('ai_provider_id', 'ai_runs_ai_provider_id_foreign'));
        }
        Schema::table('ai_runs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
            $table->dropIndex(['ai_provider_id', 'created_at']);
            $table->dropColumn(['actor_id', 'task', 'model_identifier', 'request_payload', 'result_json', 'reserved_tokens']);
        });
        Schema::table('ai_providers', fn (Blueprint $table) => $table->dropColumn('lock_version'));
    }
};
