<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adsense_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('state', 24);
            $table->text('credentials')->nullable();
            $table->json('choices')->nullable();
            $table->string('account', 64)->nullable();
            $table->string('reporting_timezone', 64)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('retry_at')->nullable();
            $table->timestamps();
        });
        Schema::create('adsense_oauth_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->char('state_hash', 64)->unique();
            $table->char('session_hash', 64);
            $table->text('verifier')->nullable();
            $table->timestamp('expires_at')->index();
        });
        Schema::create('adsense_report_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('adsense_connections')->restrictOnDelete();
            $table->string('account', 64);
            $table->date('report_date');
            $table->string('unit', 64);
            $table->char('currency', 3);
            $table->string('reporting_timezone', 64);
            $table->unsignedBigInteger('impressions')->nullable();
            $table->unsignedBigInteger('clicks')->nullable();
            $table->decimal('estimated_earnings', 22, 9)->nullable();
            $table->timestamps();
            $table->unique(['connection_id', 'account', 'report_date', 'unit', 'currency', 'reporting_timezone'], 'adsense_report_identity');
        });
        Schema::create('adsense_report_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('adsense_connections')->restrictOnDelete();
            $table->string('account', 64);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24);
            $table->unsignedInteger('row_count')->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adsense_report_runs');
        Schema::dropIfExists('adsense_report_rows');
        Schema::dropIfExists('adsense_oauth_attempts');
        Schema::dropIfExists('adsense_connections');
    }
};
