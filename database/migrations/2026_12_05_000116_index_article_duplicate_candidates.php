<?php

use App\Models\Article;
use App\Services\Research\DuplicateCandidateIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(DuplicateCandidateIndex::TABLE, function (Blueprint $table): void {
            $table->char('term', 65)->charset('ascii')->collation('ascii_bin');
            $table->foreignId('translation_id')->constrained('article_translations')->cascadeOnDelete();
            $table->primary(['term', 'translation_id']);
            $table->index('translation_id');
        });

        Article::with('translations', 'sources')->chunkById(100, function ($articles): void {
            DB::transaction(function () use ($articles): void {
                foreach ($articles as $article) {
                    app(DuplicateCandidateIndex::class)->refresh($article);
                }
            });
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(DuplicateCandidateIndex::TABLE);
    }
};
