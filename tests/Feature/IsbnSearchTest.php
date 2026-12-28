<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IsbnSearchTest extends TestCase
{
    use RefreshDatabase;

    private const ISBN = '9784873115658';

    private const API_ERROR_MESSAGE = '書籍情報の取得に失敗しました。時間をおいて再度お試しください。';

    protected function setUp(): void
    {
        parent::setUp();

        // fake し忘れても、本物の Google には通信しない
        Http::preventStrayRequests();
    }

    /**
     * Google Books API の応答のうち、書籍1件分
     */
    private function volume(string $isbn): array
    {
        return ['volumeInfo' => [
            'title' => 'リーダブルコード',
            'authors' => ['Dustin Boswell', 'Trevor Foucher'],
            'publishedDate' => '2012-06',
            'description' => '読みやすいコードの本です。',
            'imageLinks' => ['thumbnail' => 'http://books.google.com/books/content?id=1'],
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => $isbn]],
        ]];
    }

    // ---------------------------------------------------------------
    // 正常系
    // ---------------------------------------------------------------

    // 見つかった書籍の情報を、フォームで使う項目名で返す
    public function test_returns_book_information(): void
    {
        config(['services.google_books.key' => 'test-key']);
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->volume(self::ISBN)]])]);

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertOk();
        $response->assertExactJson([
            'title' => 'リーダブルコード',
            'author' => 'Dustin Boswell、Trevor Foucher',
            'published_date' => '2012-06',
            'description' => '読みやすいコードの本です。',
            'image_url' => 'https://books.google.com/books/content?id=1',
        ]);
        Http::assertSent(fn (Request $request): bool => $request['q'] === 'isbn:'.self::ISBN
            && $request['key'] === 'test-key');
    }

    // 説明や画像などがない書籍でも、エラーにならない
    public function test_returns_book_without_optional_information(): void
    {
        $volume = ['volumeInfo' => [
            'title' => '情報の少ない本',
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => self::ISBN]],
        ]];
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$volume]])]);

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertOk();
        $response->assertExactJson([
            'title' => '情報の少ない本',
            'author' => '',
            'published_date' => null,
            'description' => null,
            'image_url' => '',
        ]);
    }

    // ---------------------------------------------------------------
    // エラー
    // ---------------------------------------------------------------

    // ゲストは使えず、Google にも問い合わせない
    public function test_guest_cannot_search_by_isbn(): void
    {
        Http::fake();

        $this->get('/books/isbn/'.self::ISBN)->assertRedirect('/login');

        Http::assertNothingSent();
    }

    public static function invalidIsbns(): array
    {
        return [
            '12桁' => ['978487311565'],
            '14桁' => ['97848731156580'],
            '文字が混ざっている' => ['978487311565a'],
        ];
    }

    // 13桁の数字でなければ 422 を返し、Google に問い合わせない
    #[DataProvider('invalidIsbns')]
    public function test_invalid_isbn_returns_422(string $isbn): void
    {
        Http::fake();

        $response = $this->actingAs(User::factory()->create())->getJson("/books/isbn/{$isbn}");

        $response->assertUnprocessable();
        $response->assertExactJson(['error' => 'ISBNは13桁の数字で入力してください。']);
        Http::assertNothingSent();
    }

    // 書籍が見つからなければ 404 を返す
    public function test_returns_404_when_book_is_not_found(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['totalItems' => 0])]);

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertNotFound();
        $response->assertExactJson(['error' => '該当する書籍が見つかりませんでした。']);
    }

    // Google が ISBN の違う書籍を返したときも 404 を返す
    public function test_returns_404_when_isbn_does_not_match(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [$this->volume('9784000000000')]])]);

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertNotFound();
        $response->assertExactJson(['error' => '該当する書籍が見つかりませんでした。']);
    }

    // Google がエラーを返したときは 502 を返す
    public function test_returns_502_when_google_returns_error(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response([], 500)]);

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertStatus(502);
        $response->assertExactJson(['error' => self::API_ERROR_MESSAGE]);
    }

    // Google に接続できないときも 502 を返す
    public function test_returns_502_when_connection_fails(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $response = $this->actingAs(User::factory()->create())->getJson('/books/isbn/'.self::ISBN);

        $response->assertStatus(502);
        $response->assertExactJson(['error' => self::API_ERROR_MESSAGE]);
    }
}
