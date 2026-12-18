<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 登録者はユーザーも一緒に作る（for($user) で既存ユーザーに差し替え可能）
            'user_id' => User::factory(),
            'title' => fake()->realText(20),
            'author' => fake()->name(),
            // books.isbn は13桁・unique なので、ハイフンなし13桁を重複なしで生成する
            'isbn' => fake()->unique()->isbn13(),
            'published_date' => fake()->date(),
            'description' => fake()->realText(100),
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=Book',
        ];
    }
}
