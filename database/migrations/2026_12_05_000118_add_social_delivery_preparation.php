<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_deliveries', function (Blueprint $table): void {
            $table->json('provider_media_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_deliveries', function (Blueprint $table): void {
            $table->dropColumn('provider_media_json');
        });
    }
};
