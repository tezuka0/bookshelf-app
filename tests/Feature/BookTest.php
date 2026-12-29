<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍フォームに送る正しい入力（各テストで一部を上書きして使う）
     * ジャンルは DB に必要なので、指定がなければここで1件作る
     */
    private function validBookData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'テスト用の説明です。',
            'image_url' => 'https://example.com/cover.png',
            'genres' => [Genre::factory()->create()->id],
        ], $overrides);
    }

    // ---------------------------------------------------------------
    // 一覧・登録
    // ---------------------------------------------------------------

    // 一覧は 200 で表示される
    public function test_book_index_is_displayed(): void
    {
        Book::factory()->create();

        $response = $this->get('/books');

        $response->assertOk();
    }

    // ゲストが登録フォームを開くと /login に移動する
    public function test_guest_cannot_view_create_form(): void
    {
        $response = $this->get('/books/create');

        $response->assertRedirect('/login');
    }

    // ログインしていれば登録フォームを開け、選択肢のジャンルが出る
    public function test_user_can_view_create_form(): void
    {
        $user = User::factory()->create();
        Genre::factory()->create(['name' => 'テストジャンル']);

        $response = $this->actingAs($user)->get('/books/create');

        $response->assertOk();
        $response->assertSee('テストジャンル');
    }

    // 登録すると books と book_genre に保存され、詳細へ移動する
    public function test_user_can_store_book(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->post('/books', $this->validBookData([
            'genres' => [$genre->id],
        ]));

        $book = Book::where('isbn', '9784000000001')->first();
        $this->assertNotNull($book);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
        ]);
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', '書籍を登録しました。');
    }

    // ISBN と出版日は空でも登録でき、NULL で保存される
    public function test_user_can_store_book_without_isbn_and_published_date(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => null]);

        $response = $this->actingAs($user)
            ->post('/books', $this->validBookData(['isbn' => '', 'published_date' => '']));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('books', [
            'title' => 'テスト書籍',
            'isbn' => null,
            'published_date' => null,
        ]);

        // 詳細と編集画面も開ける
        $book = Book::where('title', 'テスト書籍')->first();
        $this->get("/books/{$book->id}")->assertOk()->assertSee('未登録');
        $this->get("/books/{$book->id}/edit")->assertOk();
    }

    public static function invalidBookData(): array
    {
        return [
            'タイトルが空' => [['title' => ''], 'title', 'タイトルは必須です。'],
            'タイトルが256文字' => [['title' => str_repeat('あ', 256)], 'title', 'タイトルは255文字以内で入力してください。'],
            '著者名が空' => [['author' => ''], 'author', '著者名は必須です。'],
            '著者名が256文字' => [['author' => str_repeat('あ', 256)], 'author', '著者名は255文字以内で入力してください。'],
            'ISBNが12桁' => [['isbn' => '978400000000'], 'isbn', 'ISBNは13桁で入力してください。'],
            '出版日が日付でない' => [['published_date' => 'not-a-date'], 'published_date', '出版日は有効な日付形式で入力してください。'],
            '画像URLの形式が違う' => [['image_url' => 'not-a-url'], 'image_url', '画像URLは有効なURL形式で入力してください。'],
            'ジャンル未選択' => [['genres' => []], 'genres', 'ジャンルを1つ以上選択してください。'],
        ];
    }

    // 入力エラーのときは日本語の文言が出て、登録されない
    #[DataProvider('invalidBookData')]
    public function test_store_book_validation_error(array $overrides, string $field, string $message): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/books/create')
            ->post('/books', $this->validBookData($overrides));

        $response->assertRedirect('/books/create');
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseCount('books', 0);
    }

    // 既に登録されている ISBN では登録できない
    public function test_store_book_with_duplicate_isbn_fails(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => '9784000000001']);

        $response = $this->actingAs($user)
            ->from('/books/create')
            ->post('/books', $this->validBookData(['isbn' => '9784000000001']));

        $response->assertRedirect('/books/create');
        $response->assertSessionHasErrors(['isbn' => 'そのISBNは既に使用されています。']);
        $this->assertDatabaseCount('books', 1);
    }

    // ---------------------------------------------------------------
    // 編集・更新
    // ---------------------------------------------------------------

    // 本人は編集画面を開ける
    public function test_owner_can_view_edit_form(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();

        $response = $this->actingAs($user)->get("/books/{$book->id}/edit");

        $response->assertOk();
    }

    // 本人が更新すると DB に反映され、ジャンルが入れ替わり、詳細へ移動する
    public function test_owner_can_update_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $genreA = Genre::factory()->create();
        $genreB = Genre::factory()->create();
        $book->genres()->attach($genreA);

        $response = $this->actingAs($user)->put("/books/{$book->id}", $this->validBookData([
            'title' => '更新後のタイトル',
            'genres' => [$genreB->id],
        ]));

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後のタイトル',
            'isbn' => '9784000000001',
        ]);
        // sync によりジャンル A が外れ、B だけが付く
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $genreB->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id, 'genre_id' => $genreA->id]);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', '書籍情報を更新しました。');
    }

    // ISBN を変えずに更新しても、重複エラーにならない
    public function test_owner_can_update_book_without_changing_isbn(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create(['isbn' => '9784000000001']);

        $response = $this->actingAs($user)->put("/books/{$book->id}", $this->validBookData([
            'title' => '更新後のタイトル',
            'isbn' => '9784000000001',
        ]));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '更新後のタイトル']);
    }

    // 更新でも入力エラーのときは日本語の文言が出て、編集画面に戻り、データは変わらない
    #[DataProvider('invalidBookData')]
    public function test_update_book_validation_error(array $overrides, string $field, string $message): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create(['title' => '元のタイトル']);

        $response = $this->actingAs($user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $this->validBookData($overrides));

        $response->assertRedirect("/books/{$book->id}/edit");
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // 更新でも、他の書籍と同じ ISBN にはできない
    public function test_update_book_with_duplicate_isbn_fails(): void
    {
        $user = User::factory()->create();
        Book::factory()->create(['isbn' => '9784000000001']);
        $book = Book::factory()->for($user)->create(['isbn' => '9784000000002']);

        $response = $this->actingAs($user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $this->validBookData(['isbn' => '9784000000001']));

        $response->assertRedirect("/books/{$book->id}/edit");
        $response->assertSessionHasErrors(['isbn' => 'そのISBNは既に使用されています。']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'isbn' => '9784000000002']);
    }

    // ---------------------------------------------------------------
    // 書籍詳細の「編集」「削除」ボタン
    // ---------------------------------------------------------------

    /**
     * 書籍詳細に、その書籍の「編集」リンクと「削除」フォームがあるかを確かめる
     */
    private function assertEditAndDeleteButtons(Book $book, bool $visible): void
    {
        $response = $this->get("/books/{$book->id}");
        $response->assertOk();

        // 「編集」「削除」の文字はレビューやお気に入りにも出るので、リンク先・送信先の URL で確かめる
        $editLink = 'href="'.route('books.edit', $book).'"';
        $deleteForm = 'action="'.route('books.destroy', $book).'"';

        if ($visible) {
            $response->assertSee($editLink, false);
            $response->assertSee($deleteForm, false);
        } else {
            $response->assertDontSee($editLink, false);
            $response->assertDontSee($deleteForm, false);
        }
    }

    // 登録者本人には「編集」「削除」が表示される
    public function test_owner_sees_edit_and_delete_buttons(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();

        $this->actingAs($user);
        $this->assertEditAndDeleteButtons($book, true);
    }

    // 他人には「編集」「削除」が表示されない
    public function test_other_user_does_not_see_edit_and_delete_buttons(): void
    {
        $book = Book::factory()->create();

        $this->actingAs(User::factory()->create());
        $this->assertEditAndDeleteButtons($book, false);
    }

    // ゲストには「編集」「削除」が表示されない
    public function test_guest_does_not_see_edit_and_delete_buttons(): void
    {
        $book = Book::factory()->create();

        $this->assertEditAndDeleteButtons($book, false);
    }

    // ---------------------------------------------------------------
    // 他人の書籍
    // ---------------------------------------------------------------

    // 他人の書籍の編集画面は 403
    public function test_other_user_cannot_view_edit_form(): void
    {
        $book = Book::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->get("/books/{$book->id}/edit");

        $response->assertForbidden();
    }

    // 他人の書籍は更新できず 403、データは変わらない
    public function test_other_user_cannot_update_book(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);
        $otherUser = User::factory()->create();

        // 認可より先にバリデーションが動くので、正しい入力を送る（不正な入力だと 302 になる）
        $response = $this->actingAs($otherUser)->put("/books/{$book->id}", $this->validBookData([
            'title' => '書き換えたタイトル',
        ]));

        $response->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // 他人の書籍は削除できず 403、データは残る
    public function test_other_user_cannot_delete_book(): void
    {
        $book = Book::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->delete("/books/{$book->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    // ---------------------------------------------------------------
    // ゲストの直接送信
    // ---------------------------------------------------------------

    // ゲストが登録を直接送ると /login に移動し、保存されない
    public function test_guest_cannot_store_book(): void
    {
        $response = $this->post('/books', $this->validBookData());

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('books', 0);
    }

    // ゲストが更新を直接送ると /login に移動し、データは変わらない
    public function test_guest_cannot_update_book(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);

        $response = $this->put("/books/{$book->id}", $this->validBookData([
            'title' => '書き換えたタイトル',
        ]));

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // ゲストが削除を直接送ると /login に移動し、データは残る
    public function test_guest_cannot_delete_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->delete("/books/{$book->id}");

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    // ---------------------------------------------------------------
    // 削除
    // ---------------------------------------------------------------

    // 本人が削除すると、書籍・レビュー・お気に入り・ジャンルの紐付けが消え、一覧へ移動する
    public function test_owner_can_delete_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        $review = Review::factory()->for($book)->create();
        $book->favoritedByUsers()->attach(User::factory()->create());

        $response = $this->actingAs($user)->delete("/books/{$book->id}");

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        // ジャンル自体は消えない
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);
        $response->assertRedirect('/books');
        $response->assertSessionHas('success', '書籍を削除しました。');
    }

    // ---------------------------------------------------------------
    // ページ分け（任意）
    // ---------------------------------------------------------------

    // 11件あると、1ページ目は10件、2ページ目は1件
    public function test_book_index_is_paginated_by_10(): void
    {
        Book::factory()->count(11)->create();

        $this->assertCount(10, $this->get('/books')->viewData('books'));
        $this->assertCount(1, $this->get('/books?page=2')->viewData('books'));
    }
}
