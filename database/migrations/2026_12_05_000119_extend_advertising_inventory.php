<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_configurations', function (Blueprint $table) {
            $table->string('name', 120)->nullable();
            $table->foreignId('creative_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->unsignedSmallInteger('priority')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->index(['ad_placement_id', 'is_active', 'archived_at', 'priority'], 'ad_eligibility_index');
        });
        Schema::table('articles', fn (Blueprint $table) => $table->string('advertising_review_hash', 64)->nullable());

        foreach (['left_sidebar_banner' => 'Left sidebar banner', 'right_sidebar_banner' => 'Right sidebar banner'] as $key => $description) {
            DB::table('ad_placements')->insertOrIgnore([
                'placement_key' => $key, 'placement_type' => 'banner', 'description' => $description,
                'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve sidebar rows referenced by inventory if the extension is rolled back.
        DB::table('ad_placements')->whereIn('placement_key', ['left_sidebar_banner', 'right_sidebar_banner'])
            ->whereNotIn('id', DB::table('ad_configurations')->select('ad_placement_id'))->delete();
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('advertising_review_hash'));
        Schema::table('ad_configurations', function (Blueprint $table) {
            $table->dropIndex('ad_eligibility_index');
            $table->dropConstrainedForeignId('creative_media_id');
            $table->dropColumn(['name', 'priority', 'archived_at', 'lock_version']);
        });
    }
};
