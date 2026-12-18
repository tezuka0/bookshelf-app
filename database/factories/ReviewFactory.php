<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 投稿者・書籍も一緒に作る（for($user) / for($book) で既存のものに差し替え可能）
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            // 評価は 1〜5、コメントは必須・1000文字以内（バリデーション仕様に合わせる）
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->realText(100),
        ];
    }
}
