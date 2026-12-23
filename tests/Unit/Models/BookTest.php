<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    // user：書籍を登録したユーザーを取得できる
    public function test_user_returns_the_user_who_registered_the_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();

        $this->assertInstanceOf(BelongsTo::class, $book->user());
        $this->assertInstanceOf(User::class, $book->user);
        $this->assertTrue($book->user->is($user));
    }

    // reviews：その書籍へのレビューだけを取得できる
    public function test_reviews_returns_reviews_of_the_book(): void
    {
        $book = Book::factory()->create();
        $bookReviews = Review::factory()->count(2)->for($book)->create();
        // 他の書籍のレビューは含まれないことを確認するため
        Review::factory()->create();

        $this->assertInstanceOf(HasMany::class, $book->reviews());
        $this->assertCount(2, $book->reviews);
        $this->assertContainsOnlyInstancesOf(Review::class, $book->reviews);
        $this->assertEqualsCanonicalizing(
            $bookReviews->pluck('id')->all(),
            $book->reviews->pluck('id')->all()
        );
    }

    // genres：中間テーブル book_genre を通して、紐づけたジャンルだけを取得できる
    public function test_genres_returns_genres_attached_to_the_book(): void
    {
        $book = Book::factory()->create();
        $genres = Genre::factory()->count(2)->create();
        // 紐づけていないジャンルは含まれないことを確認するため
        Genre::factory()->create();

        $book->genres()->attach($genres);

        $this->assertInstanceOf(BelongsToMany::class, $book->genres());
        $this->assertCount(2, $book->genres);
        $this->assertContainsOnlyInstancesOf(Genre::class, $book->genres);
        $this->assertEqualsCanonicalizing(
            $genres->pluck('id')->all(),
            $book->genres->pluck('id')->all()
        );
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genres->first()->id,
        ]);
        // withTimestamps() により中間テーブルの日時が保存される
        $this->assertNotNull($book->genres->first()->pivot->created_at);
    }

    // favoritedByUsers：中間テーブル favorites を通して、お気に入りしたユーザーだけを取得できる
    public function test_favorited_by_users_returns_users_who_favorited_the_book(): void
    {
        $book = Book::factory()->create();
        $users = User::factory()->count(2)->create();
        // お気に入りしていないユーザーは含まれないことを確認するため
        User::factory()->create();

        $book->favoritedByUsers()->attach($users);

        $this->assertInstanceOf(BelongsToMany::class, $book->favoritedByUsers());
        $this->assertCount(2, $book->favoritedByUsers);
        $this->assertContainsOnlyInstancesOf(User::class, $book->favoritedByUsers);
        $this->assertEqualsCanonicalizing(
            $users->pluck('id')->all(),
            $book->favoritedByUsers->pluck('id')->all()
        );
        $this->assertDatabaseHas('favorites', [
            'user_id' => $users->first()->id,
            'book_id' => $book->id,
        ]);
        // withTimestamps() により中間テーブルの日時が保存される
        $this->assertNotNull($book->favoritedByUsers->first()->pivot->created_at);
    }
}
