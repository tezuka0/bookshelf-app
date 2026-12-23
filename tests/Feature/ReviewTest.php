<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * レビューフォームに送る正しい入力（各テストで一部を上書きして使う）
     */
    private static function validReviewData(array $overrides = []): array
    {
        return array_merge([
            'rating' => 4,
            'comment' => 'とても面白い本でした。',
        ], $overrides);
    }

    // ---------------------------------------------------------------
    // 投稿
    // ---------------------------------------------------------------

    // ゲストが投稿すると /login に移動し、保存されない
    public function test_guest_cannot_store_review(): void
    {
        $book = Book::factory()->create();

        $response = $this->post("/books/{$book->id}/reviews", self::validReviewData());

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('reviews', 0);
    }

    // 投稿すると reviews に保存され、書籍詳細へ移動する
    public function test_user_can_store_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post("/books/{$book->id}/reviews", self::validReviewData());

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => 'とても面白い本でした。',
        ]);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', 'レビューを投稿しました。');
    }

    public static function boundaryRatings(): array
    {
        return [
            '評価1（下限）' => [1],
            '評価5（上限）' => [5],
        ];
    }

    // 評価の範囲の両端（1 と 5）は投稿できる
    #[DataProvider('boundaryRatings')]
    public function test_user_can_store_review_with_boundary_rating(int $rating): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            "/books/{$book->id}/reviews",
            self::validReviewData(['rating' => $rating])
        );

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', ['book_id' => $book->id, 'rating' => $rating]);
    }

    public static function invalidReviewData(): array
    {
        return [
            '評価が空' => [['rating' => ''], 'rating', '評価は必須です。'],
            '評価が0' => [['rating' => 0], 'rating', '評価は1〜5の整数で入力してください。'],
            '評価が6' => [['rating' => 6], 'rating', '評価は1〜5の整数で入力してください。'],
            '評価が3.5' => [['rating' => 3.5], 'rating', '評価は整数で入力してください。'],
            'コメントが空' => [['comment' => ''], 'comment', 'コメントは必須です。'],
            'コメントが1001文字' => [['comment' => str_repeat('あ', 1001)], 'comment', 'コメントは1000文字以内で入力してください。'],
        ];
    }

    // 入力エラーのときは日本語の文言が出て、書籍詳細に戻り、保存されない
    #[DataProvider('invalidReviewData')]
    public function test_store_review_validation_error(array $overrides, string $field, string $message): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // 投稿フォームは書籍詳細にあるので、エラー時はそこへ戻る
        $response = $this->actingAs($user)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/reviews", self::validReviewData($overrides));

        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseCount('reviews', 0);
    }

    // ---------------------------------------------------------------
    // 本人の編集・更新・削除
    // ---------------------------------------------------------------

    // 本人は編集画面を開ける
    public function test_owner_can_view_edit_form(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $response = $this->actingAs($user)->get("/reviews/{$review->id}/edit");

        $response->assertOk();
    }

    // 本人が更新すると DB に反映され、書籍詳細へ移動する
    public function test_owner_can_update_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create(['rating' => 2]);

        $response = $this->actingAs($user)->put("/reviews/{$review->id}", [
            'rating' => 5,
            'comment' => '読み返したら最高でした。',
        ]);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => '読み返したら最高でした。',
        ]);
        $response->assertRedirect("/books/{$review->book_id}");
        $response->assertSessionHas('success', 'レビューを更新しました。');
    }

    // 本人が削除すると reviews から消え、書籍詳細へ移動する
    public function test_owner_can_delete_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $response = $this->actingAs($user)->delete("/reviews/{$review->id}");

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $response->assertRedirect("/books/{$review->book_id}");
        $response->assertSessionHas('success', 'レビューを削除しました。');
    }

    // レビューを削除すると、そのレビューへのいいねも消える（任意）
    public function test_deleting_review_also_deletes_its_likes(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();
        $review->likedByUsers()->attach(User::factory()->create());

        $this->actingAs($user)->delete("/reviews/{$review->id}");

        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
    }

    // ---------------------------------------------------------------
    // 他人のレビュー
    // ---------------------------------------------------------------

    // 他人のレビューの編集画面は 403
    public function test_other_user_cannot_view_edit_form(): void
    {
        $review = Review::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->get("/reviews/{$review->id}/edit");

        $response->assertForbidden();
    }

    // 他人のレビューは更新できず 403、データは変わらない
    public function test_other_user_cannot_update_review(): void
    {
        $review = Review::factory()->create(['rating' => 2, 'comment' => '元のコメント']);
        $otherUser = User::factory()->create();

        // 認可より先にバリデーションが動くので、正しい入力を送る（不正な入力だと 302 になる）
        $response = $this->actingAs($otherUser)->put("/reviews/{$review->id}", [
            'rating' => 5,
            'comment' => '書き換えたコメント',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 2,
            'comment' => '元のコメント',
        ]);
    }

    // 他人のレビューは削除できず 403、データは残る
    public function test_other_user_cannot_delete_review(): void
    {
        $review = Review::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->delete("/reviews/{$review->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
