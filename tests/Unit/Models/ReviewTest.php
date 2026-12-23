<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    // user：レビューを投稿したユーザーを取得できる
    public function test_user_returns_the_user_who_posted_the_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->assertInstanceOf(BelongsTo::class, $review->user());
        $this->assertInstanceOf(User::class, $review->user);
        $this->assertTrue($review->user->is($user));
    }

    // book：レビューが属する書籍を取得できる
    public function test_book_returns_the_book_the_review_belongs_to(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();

        $this->assertInstanceOf(BelongsTo::class, $review->book());
        $this->assertInstanceOf(Book::class, $review->book);
        $this->assertTrue($review->book->is($book));
    }

    // likedByUsers：中間テーブル review_likes を通して、いいねしたユーザーだけを取得できる
    public function test_liked_by_users_returns_users_who_liked_the_review(): void
    {
        $review = Review::factory()->create();
        $users = User::factory()->count(2)->create();
        // いいねしていないユーザーは含まれないことを確認するため
        User::factory()->create();

        $review->likedByUsers()->attach($users);

        $this->assertInstanceOf(BelongsToMany::class, $review->likedByUsers());
        $this->assertCount(2, $review->likedByUsers);
        $this->assertContainsOnlyInstancesOf(User::class, $review->likedByUsers);
        $this->assertEqualsCanonicalizing(
            $users->pluck('id')->all(),
            $review->likedByUsers->pluck('id')->all()
        );
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $users->first()->id,
            'review_id' => $review->id,
        ]);
        // withTimestamps() により中間テーブルの日時が保存される
        $this->assertNotNull($review->likedByUsers->first()->pivot->created_at);
    }
}
