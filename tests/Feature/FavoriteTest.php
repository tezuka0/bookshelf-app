<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    // ゲストはお気に入りできず /login に移動し、保存されない
    public function test_guest_cannot_favorite_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->post("/books/{$book->id}/favorites");

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('favorites', 0);
    }

    // お気に入りしていない書籍で押すと favorites に保存され、元の画面に戻る
    public function test_user_can_add_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    // お気に入り済みの書籍で押すと favorites から消え、元の画面に戻る
    public function test_user_can_remove_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $user->favoriteBooks()->attach($book);

        $response = $this->actingAs($user)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    // 追加 → 解除 → 再追加で、1件 → 0件 → 1件と切り替わる
    public function test_favorite_toggles_add_remove_and_add_again(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $this->actingAs($user);

        $this->post("/books/{$book->id}/favorites");
        $this->assertDatabaseCount('favorites', 1);

        $this->post("/books/{$book->id}/favorites");
        $this->assertDatabaseCount('favorites', 0);

        $this->post("/books/{$book->id}/favorites");
        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'book_id' => $book->id]);
    }

    // 一覧ページは 200 で表示され、自分のお気に入りの書籍名が出る
    public function test_favorites_index_displays_own_favorite_books(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => '自分のお気に入りの本']);
        $user->favoriteBooks()->attach($book);

        $response = $this->actingAs($user)->get('/favorites');

        $response->assertOk();
        $response->assertSee('自分のお気に入りの本');
    }

    // 他人のお気に入りは一覧に出ない
    public function test_favorites_index_does_not_display_other_users_favorites(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherUser->favoriteBooks()->attach(Book::factory()->create(['title' => '他人のお気に入りの本']));

        $response = $this->actingAs($user)->get('/favorites');

        $response->assertOk();
        $response->assertDontSee('他人のお気に入りの本');
    }
}
