<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    /** 書籍1件分の JSON の形（一覧・詳細・登録・更新で共通） */
    private const BOOK_STRUCTURE = [
        'id',
        'title',
        'author',
        'isbn',
        'published_date',
        'description',
        'image_url',
        'genres' => ['*' => ['id', 'name']],
        'average_rating',
        'review_count',
    ];

    /**
     * API に送る正しい入力（各テストで一部を上書きして使う）
     * ジャンルは DB に必要なので、指定がなければここで作る
     */
    private function validBookData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'API書籍',
            'author' => 'API著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'API から登録した書籍です。',
            'image_url' => 'https://example.com/cover.png',
            'genres' => [Genre::factory()->create()->id],
        ], $overrides);
    }

    // ---------------------------------------------------------------
    // 一覧・詳細
    // ---------------------------------------------------------------

    // 一覧は 200 で、書籍の配列とページ情報を返す
    public function test_index_returns_books(): void
    {
        Book::factory()->count(2)->hasAttached(Genre::factory())->create();

        $response = $this->getJson('/api/v1/books');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonStructure([
            'data' => ['*' => self::BOOK_STRUCTURE],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ]);
    }

    // 詳細は 200 で、書籍とレビューを返す
    public function test_show_returns_book_with_reviews(): void
    {
        $book = Book::factory()->hasAttached(Genre::factory())->create();
        Review::factory()->for($book)->create();

        $response = $this->getJson("/api/v1/books/{$book->id}");

        $response->assertOk();
        $response->assertJsonPath('data.id', $book->id);
        $response->assertJsonStructure([
            'data' => [
                ...self::BOOK_STRUCTURE,
                'reviews' => ['*' => ['id', 'user_name', 'rating', 'comment', 'created_at']],
            ],
        ]);
    }

    // reviews は一覧には含まれず、詳細にだけ含まれる
    public function test_reviews_are_only_included_in_show(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create();

        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonMissingPath('data.0.reviews');

        $this->getJson("/api/v1/books/{$book->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.reviews');
    }

    // 件数を指定しないときは 1ページ 20件
    public function test_index_returns_20_books_per_page_by_default(): void
    {
        Book::factory()->count(21)->create();

        $response = $this->getJson('/api/v1/books');

        $response->assertOk();
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonCount(20, 'data');
    }

    // keyword を指定すると、タイトルか著者名に含む書籍だけ返る
    public function test_index_can_filter_by_keyword(): void
    {
        $byTitle = Book::factory()->create(['title' => '吾輩は猫である', 'author' => '著者A']);
        $byAuthor = Book::factory()->create(['title' => '別の本', 'author' => '猫好き太郎']);
        Book::factory()->create(['title' => '犬の本', 'author' => '著者B']);

        $response = $this->getJson('/api/v1/books?keyword=猫');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [$byTitle->id, $byAuthor->id],
            $response->json('data.*.id')
        );
    }

    // genre_id を指定すると、そのジャンルの書籍だけ返る
    public function test_index_can_filter_by_genre_id(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->hasAttached($genre)->create();
        Book::factory()->hasAttached(Genre::factory())->create();

        $response = $this->getJson("/api/v1/books?genre_id={$genre->id}");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $book->id);
    }

    // ---------------------------------------------------------------
    // 登録・更新・削除
    // ---------------------------------------------------------------

    // 登録すると 201 で、books と book_genre に保存される
    public function test_store_creates_book(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', $this->validBookData([
            'genres' => [$genre->id],
        ]));

        $response->assertCreated();
        $response->assertJsonStructure(['data' => self::BOOK_STRUCTURE]);
        $bookId = $response->json('data.id');
        $this->assertDatabaseHas('books', [
            'id' => $bookId,
            'user_id' => $user->id,
            'title' => 'API書籍',
            'isbn' => '9784000000001',
        ]);
        $this->assertDatabaseHas('book_genre', ['book_id' => $bookId, 'genre_id' => $genre->id]);
    }

    // 更新すると 200 で、DB に反映される
    public function test_update_changes_book(): void
    {
        $oldGenre = Genre::factory()->create();
        $newGenre = Genre::factory()->create();
        $book = Book::factory()->hasAttached($oldGenre)->create();
        Sanctum::actingAs($book->user);

        $response = $this->putJson("/api/v1/books/{$book->id}", $this->validBookData([
            'title' => '更新後のタイトル',
            'genres' => [$newGenre->id],
        ]));

        $response->assertOk();
        $response->assertJsonPath('data.title', '更新後のタイトル');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '更新後のタイトル']);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => $newGenre->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id, 'genre_id' => $oldGenre->id]);
    }

    // 削除すると 204 で、books から消える
    public function test_destroy_deletes_book(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs($book->user);

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    // ---------------------------------------------------------------
    // 認証（Sanctum のトークン）
    // ---------------------------------------------------------------

    public static function writeRequests(): array
    {
        return [
            'POST' => ['postJson'],
            'PUT' => ['putJson'],
            'DELETE' => ['deleteJson'],
        ];
    }

    // トークンなしの登録・更新・削除は 401 で、DB は変わらない
    #[DataProvider('writeRequests')]
    public function test_write_requests_without_token_return_401(string $method): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);
        $url = $method === 'postJson' ? '/api/v1/books' : "/api/v1/books/{$book->id}";

        $response = $this->{$method}($url, $this->validBookData());

        $response->assertUnauthorized();
        $response->assertExactJson(['message' => 'Unauthenticated.']);
        $this->assertDatabaseCount('books', 1);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // 間違ったトークンでは 401 になる
    public function test_store_with_invalid_token_returns_401(): void
    {
        $response = $this->withToken('invalid-token')
            ->postJson('/api/v1/books', $this->validBookData());

        $response->assertUnauthorized();
        $this->assertDatabaseCount('books', 0);
    }

    // 発行したトークンを Bearer で送ると、そのユーザーで登録できる
    public function test_store_with_issued_token_creates_book(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/v1/books', $this->validBookData());

        $response->assertCreated();
        $this->assertDatabaseHas('books', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
        ]);
    }

    // ---------------------------------------------------------------
    // 認可（登録者本人だけが更新・削除できる）
    // ---------------------------------------------------------------

    // 他人の書籍の更新は 403 で、DB は変わらない
    public function test_user_cannot_update_others_book(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);
        Sanctum::actingAs(User::factory()->create());

        // 認可より先に入力チェックが動くので、正しい入力を送る
        $response = $this->putJson("/api/v1/books/{$book->id}", $this->validBookData());

        $response->assertForbidden();
        $response->assertExactJson(['error' => 'この操作を実行する権限がありません。']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // 他人の書籍の削除は 403 で、DB に残る
    public function test_user_cannot_delete_others_book(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        $response->assertForbidden();
        $response->assertExactJson(['error' => 'この操作を実行する権限がありません。']);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    // 登録で他人の user_id を送っても無視され、トークンのユーザーが登録者になる
    public function test_store_ignores_user_id_in_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/books', $this->validBookData(['user_id' => $other->id]));

        $response->assertCreated();
        $this->assertDatabaseHas('books', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
        ]);
    }

    // 更新で他人の user_id を送っても、登録者は変わらない
    public function test_update_does_not_change_registrant(): void
    {
        $book = Book::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($book->user);

        $response = $this->putJson("/api/v1/books/{$book->id}", $this->validBookData(['user_id' => $other->id]));

        $response->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'user_id' => $book->user_id]);
    }

    // ---------------------------------------------------------------
    // 存在しない ID
    // ---------------------------------------------------------------

    public static function notFoundRequests(): array
    {
        return [
            'GET' => ['getJson'],
            'PUT' => ['putJson'],
            'DELETE' => ['deleteJson'],
        ];
    }

    // 存在しない ID には 404 とエラーメッセージを返す
    #[DataProvider('notFoundRequests')]
    public function test_nonexistent_book_returns_404(string $method): void
    {
        Sanctum::actingAs(User::factory()->create());

        // PUT は正しい入力を送り、422 ではなく 404 になることを確かめる
        $data = $method === 'putJson' ? $this->validBookData() : [];

        $response = $this->{$method}('/api/v1/books/99999', $data);

        $response->assertNotFound();
        $response->assertExactJson(['error' => '書籍が見つかりませんでした。']);
    }

    // ---------------------------------------------------------------
    // 入力エラー
    // ---------------------------------------------------------------

    public static function invalidBookData(): array
    {
        return [
            'タイトルが空' => [['title' => ''], 'title', 'タイトルは必須です。'],
            'ISBNが12桁' => [['isbn' => '978400000000'], 'isbn', 'ISBNは13桁で入力してください。'],
            'ジャンル未選択' => [['genres' => []], 'genres', 'ジャンルを1つ以上選択してください。'],
            'ジャンルが整数でない' => [['genres' => ['1abc']], 'genres.0', 'ジャンルIDは整数で指定してください。'],
            'ISBNが空' => [['isbn' => ''], 'isbn', 'ISBNは必須です。'],
            '出版日が空' => [['published_date' => ''], 'published_date', '出版日は必須です。'],
        ];
    }

    // 登録の入力エラーは 422 で、日本語の文言を返し、保存されない
    #[DataProvider('invalidBookData')]
    public function test_store_validation_error(array $overrides, string $field, string $message): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/books', $this->validBookData($overrides));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseCount('books', 0);
    }

    // 更新でも ISBN と出版日は必須（Web 版と違い、任意入力にしない）
    public function test_update_requires_isbn_and_published_date(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs($book->user);

        $response = $this->putJson("/api/v1/books/{$book->id}", $this->validBookData([
            'isbn' => '',
            'published_date' => '',
        ]));

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'isbn' => 'ISBNは必須です。',
            'published_date' => '出版日は必須です。',
        ]);
    }
}
