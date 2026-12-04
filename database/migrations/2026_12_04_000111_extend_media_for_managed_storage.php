<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->json('variants_json')->nullable();
            $table->json('retired_objects_json')->nullable();
            $table->string('processing_status', 24)->default('ready')->index();
            $table->unsignedInteger('lock_version')->default(1);
            $table->char('upload_key', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropUnique(['upload_key']);
            $table->dropIndex(['processing_status']);
            $table->dropColumn(['variants_json', 'retired_objects_json', 'processing_status', 'lock_version', 'upload_key']);
        });
    }
};
