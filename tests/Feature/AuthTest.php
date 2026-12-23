<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員登録フォームに送る正しい入力（各テストで一部を上書きして使う）
     */
    private static function validRegisterData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'テスト太郎',
            'email' => 'taro@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    // ---------------------------------------------------------------
    // ログイン画面へのアクセス
    // ---------------------------------------------------------------

    // ログイン済みで /login を開くと / に移動する
    public function test_authenticated_user_is_redirected_home_from_login_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/');
    }

    // ゲストは /login を開ける
    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    // ---------------------------------------------------------------
    // 会員登録
    // ---------------------------------------------------------------

    // 正しく入力すると / に移動し、ログイン状態になり、users に保存される
    public function test_user_can_register(): void
    {
        $response = $this->post('/register', self::validRegisterData());

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'テスト太郎',
            'email' => 'taro@example.com',
        ]);
    }

    public static function invalidRegisterData(): array
    {
        return [
            '名前が空' => [['name' => ''], 'name', 'お名前は必須です。'],
            'メールが空' => [['email' => ''], 'email', 'メールアドレスは必須です。'],
            'メールの形式が違う' => [['email' => 'not-an-email'], 'email', 'メールアドレスはメール形式で入力してください'],
            'パスワードが空' => [['password' => '', 'password_confirmation' => ''], 'password', 'パスワードは必須です。'],
            'パスワードが7文字' => [['password' => 'pass123', 'password_confirmation' => 'pass123'], 'password', 'パスワードは8文字以上で入力してください。'],
            '確認用と違う' => [['password_confirmation' => 'different123'], 'password', 'パスワードが確認用の入力と一致しません。'],
        ];
    }

    // 入力エラーのときは日本語の文言が出て、登録されない
    #[DataProvider('invalidRegisterData')]
    public function test_register_validation_error(array $overrides, string $field, string $message): void
    {
        $response = $this->from('/register')->post('/register', self::validRegisterData($overrides));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    // ---------------------------------------------------------------
    // ログイン
    // ---------------------------------------------------------------

    // 正しく入力すると / に移動し、ログイン状態になる
    public function test_user_can_login(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    // パスワードが違うと email にエラーが出て、ゲストのまま
    public function test_user_cannot_login_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません。']);
        $this->assertGuest();
    }

    // ---------------------------------------------------------------
    // ログアウト
    // ---------------------------------------------------------------

    // ログアウトすると /login に移動し、ゲストに戻る
    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
