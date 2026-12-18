<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // isbn => books.id の対応表
        $books = Book::pluck('id', 'isbn');

        // ユーザーの email => お気に入りにする書籍の ISBN（各3〜5冊）
        // ReviewSeeder で高評価をつけた本を中心に選んでいる
        $favorites = [
            'yamada@example.com' => [
                '9784873115658', // リーダブルコード
                '9784422100524', // 人を動かす
                '9784822289607', // FACTFULNESS
                '9784101010021', // 坊っちゃん
            ],
            'suzuki@example.com' => [
                '9784873115658', // リーダブルコード
                '9784863940246', // 7つの習慣
                '9784478025819', // 嫌われる勇気
                '9784101010014', // 吾輩は猫である
                '9784822289607', // FACTFULNESS
            ],
            'tanaka@example.com' => [
                '9784309226712', // サピエンス全史
                '9784822289607', // FACTFULNESS
                '9784873115658', // リーダブルコード
            ],
            'sato@example.com' => [
                '9784101010021', // 坊っちゃん
                '9784309226712', // サピエンス全史
                '9784422100524', // 人を動かす
                '9784822251468', // コンテナ物語
            ],
            'takahashi@example.com' => [
                '9784101010014', // 吾輩は猫である
                '9784048930598', // Clean Code
                '9784822251468', // コンテナ物語
            ],
        ];

        foreach ($favorites as $email => $isbns) {
            $user = User::where('email', $email)->firstOrFail();

            $bookIds = collect($isbns)->map(fn (string $isbn) => $books[$isbn]);

            $user->favoriteBooks()->syncWithoutDetaching($bookIds);
        }
    }
}
