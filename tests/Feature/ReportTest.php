<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 指定したユーザーでレポートを開き、画面に渡された集計結果を返す
     */
    private function stats(User $user): array
    {
        $response = $this->actingAs($user)->get('/reports');
        $response->assertOk();

        return $response->viewData('stats');
    }

    /**
     * 指定した評価のレビューを1件作る（書籍の指定がなければ、新しい書籍に投稿する）
     */
    private function review(User $user, int $rating, ?Book $book = null): Review
    {
        return Review::factory()
            ->for($user)
            ->for($book ?? Book::factory()->create())
            ->create(['rating' => $rating]);
    }

    // ---------------------------------------------------------------
    // 画面アクセス
    // ---------------------------------------------------------------

    // ゲストはログイン画面へリダイレクトされる
    public function test_guest_cannot_view_report(): void
    {
        $this->get('/reports')->assertRedirect('/login');
    }

    // レビューがなくても、エラーにならずに表示される
    public function test_report_is_displayed_without_reviews(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/reports');

        $response->assertOk();
        $response->assertSee('4星以上の書籍がありません');
        $response->assertSee('ジャンルが設定された書籍のレビューがありません');
        $stats = $response->viewData('stats');
        $this->assertSame(['total_reviews' => 0, 'books_read' => 0, 'average_rating' => 0], $stats['summary']);
        $this->assertSame([0, 0, 0, 0, 0], $stats['rating_distribution']->all());
    }

    // 他人のレビューは集計に含まれない
    public function test_report_does_not_include_others_reviews(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->hasAttached(Genre::factory())->create();
        $this->review(User::factory()->create(), 5, $book);

        $stats = $this->stats($user);

        $this->assertSame(0, $stats['summary']['total_reviews']);
        $this->assertSame(0, $stats['rating_distribution']->sum());
        $this->assertCount(0, $stats['top_rated_books']);
        $this->assertCount(0, $stats['genre_ratings']);
    }

    // ---------------------------------------------------------------
    // 基本サマリー・評価分布
    // ---------------------------------------------------------------

    // 同じ書籍への2件のレビューは、読了冊数では1冊と数える
    public function test_summary_counts_unique_books(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $this->review($user, 5, $book);
        $this->review($user, 4, $book);
        $this->review($user, 3);

        $summary = $this->stats($user)['summary'];

        $this->assertSame(3, $summary['total_reviews']);
        $this->assertSame(2, $summary['books_read']);
        $this->assertEquals(4, $summary['average_rating']);
    }

    // ★1から順に件数が並び、レビューのない評価は0件になる
    public function test_rating_distribution_has_five_ratings(): void
    {
        $user = User::factory()->create();
        collect([1, 3, 3, 5])->each(fn (int $rating) => $this->review($user, $rating));

        $this->assertSame([1, 0, 2, 0, 1], $this->stats($user)['rating_distribution']->all());
    }

    // ---------------------------------------------------------------
    // 高評価書籍 TOP5
    // ---------------------------------------------------------------

    // ★4以上の書籍だけを、評価の高い順に最大5冊表示する
    public function test_top_rated_books_are_sorted_and_limited_to_5(): void
    {
        $user = User::factory()->create();
        collect([4, 3, 5, 4, 5, 4, 4])->each(fn (int $rating) => $this->review($user, $rating));

        $books = $this->stats($user)['top_rated_books'];

        $this->assertSame([5, 5, 4, 4, 4], $books->pluck('rating')->all());
        $this->assertSame([0, 1, 2, 3, 4], $books->keys()->all());
    }

    // ★3以下の書籍は表示しない
    public function test_low_rated_books_are_not_in_top_rated_books(): void
    {
        $user = User::factory()->create();
        $this->review($user, 3);

        $this->assertCount(0, $this->stats($user)['top_rated_books']);
    }

    // 同じ書籍に複数のレビューがあるときは、高いほうの評価で1回だけ表示する
    public function test_top_rated_books_show_same_book_once(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => '2回読んだ本', 'author' => '著者A']);
        $this->review($user, 5, $book);
        $this->review($user, 4, $book);

        $this->assertSame(
            [['id' => $book->id, 'title' => '2回読んだ本', 'author' => '著者A', 'rating' => 5]],
            $this->stats($user)['top_rated_books']->all()
        );
    }

    // ---------------------------------------------------------------
    // ジャンル別評価傾向 TOP5
    // ---------------------------------------------------------------

    // ジャンルごとの平均評価と件数を、平均の高い順（同じなら件数の多い順）に表示する
    public function test_genre_ratings_are_aggregated_and_sorted(): void
    {
        $user = User::factory()->create();
        $novel = Genre::factory()->create(['name' => '小説']);
        $business = Genre::factory()->create(['name' => 'ビジネス']);
        $history = Genre::factory()->create(['name' => '歴史']);
        // 小説：平均2（1件）、歴史：平均4（1件）、ビジネス：平均4（2件）
        $this->review($user, 2, Book::factory()->hasAttached($novel)->create());
        $this->review($user, 3, Book::factory()->hasAttached($business)->create());
        $this->review($user, 5, Book::factory()->hasAttached($business)->create());
        $this->review($user, 4, Book::factory()->hasAttached($history)->create());

        $genres = $this->stats($user)['genre_ratings'];

        $this->assertSame(['ビジネス', '歴史', '小説'], $genres->pluck('name')->all());
        $this->assertSame([2, 1, 1], $genres->pluck('count')->all());
        $this->assertEquals([4, 4, 2], $genres->pluck('average_rating')->all());
        $this->assertSame([0, 1, 2], $genres->keys()->all());
    }

    // ジャンルが2つある書籍のレビューは、両方のジャンルに数える
    public function test_review_is_counted_in_every_genre_of_the_book(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();
        $this->review($user, 5, Book::factory()->hasAttached($genres)->create());

        $this->assertEqualsCanonicalizing(
            $genres->pluck('id')->all(),
            $this->stats($user)['genre_ratings']->pluck('id')->all()
        );
    }

    // ジャンルは最大5件表示する
    public function test_genre_ratings_are_limited_to_5(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(6)->create();
        $this->review($user, 5, Book::factory()->hasAttached($genres)->create());

        $this->assertCount(5, $this->stats($user)['genre_ratings']);
    }

    // ---------------------------------------------------------------
    // 画面表示・N+1
    // ---------------------------------------------------------------

    // 書籍とジャンルの詳細画面へのリンクを表示する
    public function test_report_has_links_to_book_and_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->hasAttached($genre)->create();
        $this->review($user, 5, $book);

        $response = $this->actingAs($user)->get('/reports');

        $response->assertOk();
        $response->assertSee(route('books.show', $book));
        $response->assertSee(route('genres.show', $genre));
    }

    // レビューが増えても、SQL の実行回数は変わらない
    public function test_query_count_does_not_depend_on_number_of_reviews(): void
    {
        $countQueries = function (int $reviewCount): int {
            $user = User::factory()->create();
            Book::factory()->count($reviewCount)->hasAttached(Genre::factory())->create()
                ->each(fn (Book $book) => $this->review($user, 5, $book));

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->stats($user);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($countQueries(1), $countQueries(5));
    }
}
