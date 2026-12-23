<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 指定したタイトルの書籍を作り、評価のリストどおりにレビューを付ける
     */
    private function createBookWithRatings(string $title, array $ratings): Book
    {
        $book = Book::factory()->create(['title' => $title]);

        foreach ($ratings as $rating) {
            Review::factory()->for($book)->create(['rating' => $rating]);
        }

        return $book;
    }

    // 平均評価の高い順に書籍名が並ぶ
    public function test_books_are_ordered_by_average_rating_desc(): void
    {
        // 作る順番と順位をわざとずらし、登録順で並んでいないことも確かめる
        $this->createBookWithRatings('平均3.0の本', [3]);
        $this->createBookWithRatings('平均5.0の本', [5, 5]);
        $this->createBookWithRatings('平均4.5の本', [4, 5]);

        $response = $this->get('/ranking');

        $response->assertOk();
        $response->assertSeeInOrder(['平均5.0の本', '平均4.5の本', '平均3.0の本']);
    }

    // レビューのある書籍が11冊あっても、出るのは10冊だけ
    public function test_ranking_shows_at_most_10_books(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->createBookWithRatings("上位の本{$i}", [5]);
        }
        // 11位になる書籍（平均評価がいちばん低い）
        $this->createBookWithRatings('圏外になる本', [1]);

        $response = $this->get('/ranking');

        $response->assertOk();
        $this->assertCount(10, $response->viewData('rankedBooks'));
        $response->assertDontSee('圏外になる本');
    }

    // レビューのない書籍はランキングに出ない
    public function test_books_without_reviews_are_not_shown(): void
    {
        $this->createBookWithRatings('レビューのある本', [4]);
        Book::factory()->create(['title' => 'レビューのない本']);

        $response = $this->get('/ranking');

        $response->assertOk();
        $response->assertSee('レビューのある本');
        $response->assertDontSee('レビューのない本');
    }

    // レビューが1件もないときは、案内の文言が出る
    public function test_ranking_shows_message_when_no_reviews(): void
    {
        Book::factory()->create();

        $response = $this->get('/ranking');

        $response->assertOk();
        $response->assertSee('まだレビューが投稿された書籍がありません。');
    }
}
