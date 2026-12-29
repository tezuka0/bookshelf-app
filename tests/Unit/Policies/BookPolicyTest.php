<?php

namespace Tests\Unit\Policies;

use App\Models\Book;
use App\Models\User;
use App\Policies\BookPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookPolicyTest extends TestCase
{
    use RefreshDatabase;

    public static function abilities(): array
    {
        return [
            '更新' => ['update'],
            '削除' => ['delete'],
        ];
    }

    // 登録者本人は、更新・削除できる
    #[DataProvider('abilities')]
    public function test_owner_is_allowed(string $ability): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();

        $this->assertTrue((new BookPolicy)->{$ability}($owner, $book));
    }

    // 他人は、更新・削除できない
    #[DataProvider('abilities')]
    public function test_other_user_is_denied(string $ability): void
    {
        $book = Book::factory()->create();
        $otherUser = User::factory()->create();

        $this->assertFalse((new BookPolicy)->{$ability}($otherUser, $book));
    }

    // Book と BookPolicy が結び付いていて、$user->can() でも同じ結果になる
    #[DataProvider('abilities')]
    public function test_policy_is_used_by_gate(string $ability): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        $otherUser = User::factory()->create();

        $this->assertTrue($owner->can($ability, $book));
        $this->assertFalse($otherUser->can($ability, $book));
    }
}
