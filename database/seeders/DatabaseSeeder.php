<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 外部キーの参照先が先に入るよう、依存関係の順に呼び出す
        $this->call([
            UserSeeder::class,       // users
            GenreSeeder::class,      // genres
            BookSeeder::class,       // books, book_genre（users・genres が必要）
            ReviewSeeder::class,     // reviews（users・books が必要）
            FavoriteSeeder::class,   // favorites（users・books が必要）
            ReviewLikeSeeder::class, // review_likes（users・reviews が必要）
            ReadingPlanSeeder::class, // reading_plans（users・books が必要）
        ]);
    }
}
