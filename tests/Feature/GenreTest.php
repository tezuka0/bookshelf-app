<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // ジャンル管理はすべてログイン必須なので、各テストで使うユーザーを用意する
        $this->user = User::factory()->create();
    }

    // ---------------------------------------------------------------
    // 一覧・詳細
    // ---------------------------------------------------------------

    // 一覧は 200 で表示され、ジャンル名が出る
    public function test_genre_index_is_displayed(): void
    {
        Genre::factory()->create(['name' => 'テストジャンル']);

        $response = $this->actingAs($this->user)->get('/genres');

        $response->assertOk();
        $response->assertSee('テストジャンル');
    }

    // 詳細にはそのジャンルの書籍だけが出る
    public function test_genre_show_displays_only_books_of_the_genre(): void
    {
        $genre = Genre::factory()->create();
        $otherGenre = Genre::factory()->create();
        Book::factory()->create(['title' => '対象ジャンルの本'])->genres()->attach($genre);
        Book::factory()->create(['title' => '別ジャンルの本'])->genres()->attach($otherGenre);

        $response = $this->actingAs($this->user)->get("/genres/{$genre->id}");

        $response->assertOk();
        $response->assertSee('対象ジャンルの本');
        $response->assertDontSee('別ジャンルの本');
    }

    // 詳細は 11冊あると、1ページ目は10件、2ページ目は1件
    public function test_genre_show_is_paginated_by_10(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->count(11)->hasAttached($genre)->create();

        $this->actingAs($this->user);
        $this->assertCount(10, $this->get("/genres/{$genre->id}")->viewData('books'));
        $this->assertCount(1, $this->get("/genres/{$genre->id}?page=2")->viewData('books'));
    }

    // ---------------------------------------------------------------
    // 登録
    // ---------------------------------------------------------------

    // 登録画面を開ける
    public function test_user_can_view_create_form(): void
    {
        $response = $this->actingAs($this->user)->get('/genres/create');

        $response->assertOk();
    }

    // 登録すると保存され、一覧へ移動する
    public function test_user_can_store_genre(): void
    {
        $response = $this->actingAs($this->user)->post('/genres', ['name' => 'テストジャンル']);

        $this->assertDatabaseHas('genres', ['name' => 'テストジャンル']);
        $response->assertRedirect('/genres');
        $response->assertSessionHas('success', 'ジャンルを作成しました。');
    }

    public static function invalidGenreNames(): array
    {
        return [
            'ジャンル名が空' => ['', 'ジャンル名は必須です。'],
            'ジャンル名が256文字' => [str_repeat('あ', 256), 'ジャンル名は255文字以内で入力してください。'],
        ];
    }

    // 入力エラーのときは日本語の文言が出て、登録されない
    #[DataProvider('invalidGenreNames')]
    public function test_store_genre_validation_error(string $name, string $message): void
    {
        $response = $this->actingAs($this->user)
            ->from('/genres/create')
            ->post('/genres', ['name' => $name]);

        $response->assertRedirect('/genres/create');
        $response->assertSessionHasErrors(['name' => $message]);
        $this->assertDatabaseCount('genres', 0);
    }

    // 既にあるジャンル名では登録できない
    public function test_store_genre_with_duplicate_name_fails(): void
    {
        Genre::factory()->create(['name' => 'テストジャンル']);

        $response = $this->actingAs($this->user)
            ->from('/genres/create')
            ->post('/genres', ['name' => 'テストジャンル']);

        $response->assertRedirect('/genres/create');
        $response->assertSessionHasErrors(['name' => 'そのジャンル名は既に使用されています。']);
        $this->assertDatabaseCount('genres', 1);
    }

    // ---------------------------------------------------------------
    // 更新
    // ---------------------------------------------------------------

    // 編集画面を開け、今のジャンル名が入っている
    public function test_user_can_view_edit_form(): void
    {
        $genre = Genre::factory()->create(['name' => 'テストジャンル']);

        $response = $this->actingAs($this->user)->get("/genres/{$genre->id}/edit");

        $response->assertOk();
        $response->assertSee('テストジャンル');
    }

    // 更新すると DB に反映され、一覧へ移動する
    public function test_user_can_update_genre(): void
    {
        $genre = Genre::factory()->create(['name' => '元のジャンル']);

        $response = $this->actingAs($this->user)->put("/genres/{$genre->id}", ['name' => '更新後のジャンル']);

        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '更新後のジャンル']);
        $response->assertRedirect('/genres');
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
    }

    // 名前を変えずに更新しても、重複エラーにならない
    public function test_user_can_update_genre_without_changing_name(): void
    {
        $genre = Genre::factory()->create(['name' => 'テストジャンル']);

        $response = $this->actingAs($this->user)->put("/genres/{$genre->id}", ['name' => 'テストジャンル']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/genres');
    }

    // ---------------------------------------------------------------
    // 削除
    // ---------------------------------------------------------------

    // 書籍が紐付いたジャンルは削除できず、genres と book_genre は残る
    public function test_genre_with_books_cannot_be_deleted(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach($genre);

        $response = $this->actingAs($this->user)->delete("/genres/{$genre->id}");

        $response->assertRedirect('/genres');
        $response->assertSessionHas('error', 'このジャンルには書籍が紐付いているため削除できません。');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $genre->id]);
    }

    // 紐付きのないジャンルは削除でき、一覧へ移動する
    public function test_genre_without_books_can_be_deleted(): void
    {
        $genre = Genre::factory()->create();

        $response = $this->actingAs($this->user)->delete("/genres/{$genre->id}");

        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
        $response->assertRedirect('/genres');
        $response->assertSessionHas('success', 'ジャンルを削除しました。');
    }
}
