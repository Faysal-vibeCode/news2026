<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_placements', function (Blueprint $table) {
            $table->id();
            $table->string('placement_key', 64)->unique();
            $table->string('placement_type', 32)->index();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('ad_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_placement_id')->constrained('ad_placements')->restrictOnDelete();
            $table->string('provider_key', 64);
            $table->string('slot_identifier', 190)->nullable();
            $table->json('safe_config_json')->nullable();
            $table->string('device_visibility', 32)->default('all');
            $table->unsignedInteger('frequency_cap_minutes')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['ad_placement_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_configurations');
        Schema::dropIfExists('ad_placements');
    }
};
