<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    // books：ユーザーが登録した書籍だけを取得できる
    public function test_books_returns_books_registered_by_the_user(): void
    {
        $user = User::factory()->create();
        $myBooks = Book::factory()->count(2)->for($user)->create();
        // 他のユーザーの書籍は含まれないことを確認するため
        Book::factory()->create();

        $this->assertInstanceOf(HasMany::class, $user->books());
        $this->assertCount(2, $user->books);
        $this->assertContainsOnlyInstancesOf(Book::class, $user->books);
        $this->assertEqualsCanonicalizing(
            $myBooks->pluck('id')->all(),
            $user->books->pluck('id')->all()
        );
    }

    // reviews：ユーザーが投稿したレビューだけを取得できる
    public function test_reviews_returns_reviews_posted_by_the_user(): void
    {
        $user = User::factory()->create();
        $myReviews = Review::factory()->count(2)->for($user)->create();
        // 他のユーザーのレビューは含まれないことを確認するため
        Review::factory()->create();

        $this->assertInstanceOf(HasMany::class, $user->reviews());
        $this->assertCount(2, $user->reviews);
        $this->assertContainsOnlyInstancesOf(Review::class, $user->reviews);
        $this->assertEqualsCanonicalizing(
            $myReviews->pluck('id')->all(),
            $user->reviews->pluck('id')->all()
        );
    }

    // favoriteBooks：中間テーブル favorites を通して、お気に入りした書籍だけを取得できる
    public function test_favorite_books_returns_books_favorited_by_the_user(): void
    {
        $user = User::factory()->create();
        $favoriteBooks = Book::factory()->count(2)->create();
        // お気に入りしていない書籍は含まれないことを確認するため
        Book::factory()->create();

        $user->favoriteBooks()->attach($favoriteBooks);

        $this->assertInstanceOf(BelongsToMany::class, $user->favoriteBooks());
        $this->assertCount(2, $user->favoriteBooks);
        $this->assertContainsOnlyInstancesOf(Book::class, $user->favoriteBooks);
        $this->assertEqualsCanonicalizing(
            $favoriteBooks->pluck('id')->all(),
            $user->favoriteBooks->pluck('id')->all()
        );
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $favoriteBooks->first()->id,
        ]);
        // withTimestamps() により中間テーブルの日時が保存される
        $this->assertNotNull($user->favoriteBooks->first()->pivot->created_at);
    }

    // likedReviews：中間テーブル review_likes を通して、いいねしたレビューだけを取得できる
    public function test_liked_reviews_returns_reviews_liked_by_the_user(): void
    {
        $user = User::factory()->create();
        $likedReviews = Review::factory()->count(2)->create();
        // いいねしていないレビューは含まれないことを確認するため
        Review::factory()->create();

        $user->likedReviews()->attach($likedReviews);

        $this->assertInstanceOf(BelongsToMany::class, $user->likedReviews());
        $this->assertCount(2, $user->likedReviews);
        $this->assertContainsOnlyInstancesOf(Review::class, $user->likedReviews);
        $this->assertEqualsCanonicalizing(
            $likedReviews->pluck('id')->all(),
            $user->likedReviews->pluck('id')->all()
        );
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $likedReviews->first()->id,
        ]);
        // withTimestamps() により中間テーブルの日時が保存される
        $this->assertNotNull($user->likedReviews->first()->pivot->created_at);
    }
}
