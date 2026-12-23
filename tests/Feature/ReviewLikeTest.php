<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewLikeTest extends TestCase
{
    use RefreshDatabase;

    // ゲストはいいねできず /login に移動し、保存されない
    public function test_guest_cannot_like_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->post("/reviews/{$review->id}/like");

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('review_likes', 0);
    }

    // 追加 → 解除 → 再追加で、1件 → 0件 → 1件と切り替わり、元の画面に戻る
    public function test_like_toggles_add_remove_and_add_again(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();
        $this->actingAs($user)->from("/books/{$review->book_id}");

        $response = $this->post("/reviews/{$review->id}/like");
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertDatabaseCount('review_likes', 1);
        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);

        $response = $this->post("/reviews/{$review->id}/like");
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertDatabaseCount('review_likes', 0);

        $response = $this->post("/reviews/{$review->id}/like");
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertDatabaseCount('review_likes', 1);
        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);
    }

    // 自分のレビューにもいいねできる
    public function test_user_can_like_own_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->actingAs($user)->post("/reviews/{$review->id}/like");

        $this->assertDatabaseHas('review_likes', ['user_id' => $user->id, 'review_id' => $review->id]);
    }
}
