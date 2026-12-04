<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('credential_expires_at')->nullable();
            $table->timestamp('refresh_started_at')->nullable();
            $table->unsignedInteger('authorization_version')->default(0);
            $table->unsignedBigInteger('start_event_id')->default(0);
            $table->boolean('is_simulated')->default(false);
            $table->json('distribution_json')->nullable();
        });
        Schema::table('social_deliveries', function (Blueprint $table): void {
            $table->json('payload_json')->nullable();
            $table->timestamp('attempt_started_at')->nullable();
            $table->boolean('is_simulated')->default(false);
            $table->index(['status', 'attempt_started_at'], 'social_sending_recovery_idx');
        });
        Schema::create('social_oauth_attempts', function (Blueprint $table): void {
            $table->char('state_hash', 64)->primary();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('platform', 32);
            $table->char('session_hash', 64);
            $table->char('redirect_hash', 64);
            $table->text('encrypted_verifier')->nullable();
            $table->longText('encrypted_destinations')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_oauth_attempts');
        Schema::table('social_deliveries', function (Blueprint $table): void {
            $table->dropIndex('social_sending_recovery_idx');
            $table->dropColumn(['payload_json', 'attempt_started_at', 'is_simulated']);
        });
        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('authorized_by');
            $table->dropColumn(['verified_at', 'credential_expires_at', 'refresh_started_at', 'authorization_version', 'start_event_id', 'is_simulated', 'distribution_json']);
        });
    }
};
