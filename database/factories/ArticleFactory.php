<?php

namespace Database\Factories;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => User::factory(),
            'category_id' => Category::factory(),
            'featured_media_id' => null,
            'content_type' => ArticleContentType::News,
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Pending,
            'is_featured' => false,
            'is_story' => false,
            'is_ai_assisted' => false,
        ];
    }
}
