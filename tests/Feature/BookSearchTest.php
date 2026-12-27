<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 一覧に表示された書籍のタイトルを、表示順に返す
     */
    private function titles(string $url): array
    {
        $response = $this->get($url);
        $response->assertOk();

        return $response->viewData('books')->pluck('title')->all();
    }

    // ---------------------------------------------------------------
    // 検索・フィルタ
    // ---------------------------------------------------------------

    // キーワードは、タイトルか著者名に含む書籍だけを表示する
    public function test_can_search_by_keyword(): void
    {
        Book::factory()->create(['title' => '吾輩は猫である', 'author' => '著者A']);
        Book::factory()->create(['title' => '別の本', 'author' => '猫好き太郎']);
        Book::factory()->create(['title' => '犬の本', 'author' => '著者B']);

        $this->assertEqualsCanonicalizing(
            ['吾輩は猫である', '別の本'],
            $this->titles('/books?keyword=猫')
        );
    }

    // ジャンルは、そのジャンルが付いた書籍だけを表示する
    public function test_can_filter_by_genre(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->hasAttached($genre)->create(['title' => '対象の本']);
        Book::factory()->hasAttached(Genre::factory())->create(['title' => '別ジャンルの本']);

        $this->assertSame(['対象の本'], $this->titles("/books?genre={$genre->id}"));
    }

    // キーワードとジャンルを組み合わせると、両方に合う書籍だけを表示する
    public function test_can_combine_keyword_and_genre(): void
    {
        $genre = Genre::factory()->create();
        $otherGenre = Genre::factory()->create();
        Book::factory()->hasAttached($genre)->create(['title' => '猫の本', 'author' => '著者A']);
        Book::factory()->hasAttached($genre)->create(['title' => '犬の本', 'author' => '著者B']);
        // キーワードは一致するが、ジャンルが違う
        Book::factory()->hasAttached($otherGenre)->create(['title' => '猫の写真集', 'author' => '猫好き太郎']);

        $this->assertSame(['猫の本'], $this->titles("/books?keyword=猫&genre={$genre->id}"));
    }

    // 一致する書籍がないときは、メッセージを表示する
    public function test_message_is_shown_when_no_book_matches(): void
    {
        Book::factory()->create(['title' => '犬の本', 'author' => '著者A']);

        $response = $this->get('/books?keyword=猫');

        $response->assertOk();
        $response->assertSee('書籍が見つかりませんでした。');
        $response->assertDontSee('犬の本');
    }

    // 検索フォームに、ジャンルの選択肢を表示する
    public function test_genre_options_are_shown(): void
    {
        Genre::factory()->create(['name' => '小説']);

        $this->get('/books')->assertOk()->assertSee('小説');
    }

    // ---------------------------------------------------------------
    // ソート
    // ---------------------------------------------------------------

    public static function sortOrders(): array
    {
        return [
            '指定なし' => ['', ['A', 'C', 'B']],
            'newest' => ['?sort=newest', ['A', 'C', 'B']],
            'latest' => ['?sort=latest', ['A', 'C', 'B']],
            '知らない値' => ['?sort=unknown', ['A', 'C', 'B']],
            'oldest' => ['?sort=oldest', ['B', 'C', 'A']],
            'title' => ['?sort=title', ['A', 'B', 'C']],
        ];
    }

    // 並び順の指定どおりに表示する（指定なしと知らない値は新しい順）
    #[DataProvider('sortOrders')]
    public function test_books_are_sorted(string $query, array $expected): void
    {
        // 登録した順番（id）と登録日時の順番を、わざと変えておく
        Book::factory()->create(['title' => 'A', 'created_at' => '2026-01-03 00:00:00']);
        Book::factory()->create(['title' => 'B', 'created_at' => '2026-01-01 00:00:00']);
        Book::factory()->create(['title' => 'C', 'created_at' => '2026-01-02 00:00:00']);

        $this->assertSame($expected, $this->titles("/books{$query}"));
    }

    // 評価順は平均評価の高い順で、レビューのない書籍は最後になる
    public function test_books_are_sorted_by_rating(): void
    {
        $low = Book::factory()->create(['title' => '評価2']);
        $high = Book::factory()->create(['title' => '評価5']);
        Book::factory()->create(['title' => 'レビューなし']);
        Review::factory()->for($low)->create(['rating' => 2]);
        Review::factory()->for($high)->create(['rating' => 5]);

        $this->assertSame(['評価5', '評価2', 'レビューなし'], $this->titles('/books?sort=rating'));
    }

    // ---------------------------------------------------------------
    // ページネーション
    // ---------------------------------------------------------------

    // ページを移動するリンクに、検索条件と並び順が残る
    public function test_pagination_links_keep_conditions(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->count(11)->hasAttached($genre)->create(['title' => 'neko']);

        $response = $this->get("/books?keyword=neko&genre={$genre->id}&sort=oldest");

        $response->assertOk();
        $response->assertSee("keyword=neko&genre={$genre->id}&sort=oldest&page=2");
    }
}
