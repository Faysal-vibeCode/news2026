<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleRevision>
 */
class ArticleRevisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'revision_no' => 1,
            'editor_id' => User::factory(),
            'snapshot_json' => ['headline' => '[SYNTHETIC FIXTURE] Snapshot'],
            'verification_status' => VerificationStatus::Pending,
            'verification_report_json' => null,
            'is_significant_correction' => false,
            'correction_note' => null,
        ];
    }
}
