<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * URL の {book}・{genre}・{review} を、テスト用に作ったデータの ID に置き換える
     * （データプロバイダはアプリ起動前に動くので、ここでモデルを作る）
     */
    private function resolveUri(string $uri): string
    {
        $review = Review::factory()->create();
        $genre = Genre::factory()->create();

        return str_replace(
            ['{book}', '{genre}', '{review}'],
            [$review->book_id, $genre->id, $review->id],
            $uri
        );
    }

    public static function guestAccessiblePages(): array
    {
        return [
            'トップ' => ['/'],
            '書籍一覧' => ['/books'],
            '書籍詳細' => ['/books/{book}'],
            'ランキング' => ['/ranking'],
        ];
    }

    public static function authRequiredPages(): array
    {
        return [
            '書籍登録' => ['/books/create'],
            '書籍編集' => ['/books/{book}/edit'],
            'お気に入り一覧' => ['/favorites'],
            'ジャンル一覧' => ['/genres'],
            'ジャンル登録' => ['/genres/create'],
            'ジャンル詳細' => ['/genres/{genre}'],
            'ジャンル編集' => ['/genres/{genre}/edit'],
            'レビュー編集' => ['/reviews/{review}/edit'],
        ];
    }

    // ゲストでも公開ページは表示できる
    #[DataProvider('guestAccessiblePages')]
    public function test_guest_can_view_public_page(string $uri): void
    {
        $response = $this->get($this->resolveUri($uri));

        $response->assertOk();
    }

    // ゲストがログイン必須のページを開くと /login に移動する
    #[DataProvider('authRequiredPages')]
    public function test_guest_is_redirected_to_login_from_auth_required_page(string $uri): void
    {
        $response = $this->get($this->resolveUri($uri));

        $response->assertRedirect('/login');
    }

    // 存在しない書籍 ID の詳細ページは 404
    public function test_nonexistent_book_returns_404(): void
    {
        $response = $this->get('/books/99999');

        $response->assertNotFound();
    }
}
