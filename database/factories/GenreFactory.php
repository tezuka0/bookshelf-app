<?php

namespace Database\Factories;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Genre>
 */
class GenreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // genres.name は unique 制約があるので unique() で重複を防ぐ
            // GenreSeeder の10件（小説・ビジネスなど）とは重ならない名前だけを並べる
            'name' => fake()->unique()->randomElement([
                'ミステリー', 'SF', 'ファンタジー', 'ホラー', '恋愛',
                '時代小説', '純文学', '児童書', '絵本', '漫画',
                '詩歌', '哲学', '心理学', '宗教', '経済',
                '政治', '法律', '教育', '医学', '健康',
                'スポーツ', '音楽', '映画', '写真', 'デザイン',
                '建築', '語学', '資格', 'ノンフィクション', '自然',
            ]),
        ];
    }
}
