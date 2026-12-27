<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
     * 登録者とジャンルは DB に必要なので、指定がなければここで作る
     * 値に null を指定した項目は、送信データから取り除く（「項目なし」を表す）
     */
    private function validBookData(array $overrides = []): array
    {
        $data = array_merge([
            'user_id' => User::factory()->create()->id,
            'title' => 'API書籍',
            'author' => 'API著者',
            'isbn' => '9784000000001',
            'published_date' => '2024-01-15',
            'description' => 'API から登録した書籍です。',
            'image_url' => 'https://example.com/cover.png',
            'genres' => [Genre::factory()->create()->id],
        ], $overrides);

        return array_filter($data, fn ($value) => $value !== null);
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

        $response = $this->postJson('/api/v1/books', $this->validBookData([
            'user_id' => $user->id,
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

        $response = $this->putJson("/api/v1/books/{$book->id}", $this->validBookData([
            'user_id' => $book->user_id,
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

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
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
            'user_idなし' => [['user_id' => null], 'user_id', '登録者IDは必須です。'],
            '存在しないuser_id' => [['user_id' => 99999], 'user_id', '指定された登録者は存在しません。'],
            'ジャンルが整数でない' => [['genres' => ['1abc']], 'genres.0', 'ジャンルIDは整数で指定してください。'],
            'ISBNが空' => [['isbn' => ''], 'isbn', 'ISBNは必須です。'],
            '出版日が空' => [['published_date' => ''], 'published_date', '出版日は必須です。'],
        ];
    }

    // 登録の入力エラーは 422 で、日本語の文言を返し、保存されない
    #[DataProvider('invalidBookData')]
    public function test_store_validation_error(array $overrides, string $field, string $message): void
    {
        $response = $this->postJson('/api/v1/books', $this->validBookData($overrides));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseCount('books', 0);
    }

    // 更新でも ISBN と出版日は必須（Web 版と違い、任意入力にしない）
    public function test_update_requires_isbn_and_published_date(): void
    {
        $book = Book::factory()->create();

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
