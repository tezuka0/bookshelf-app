<?php

namespace Tests\Unit\Models;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    // user・book：計画者と対象の書籍を取得でき、逆向きにも取得できる
    public function test_reading_plan_belongs_to_user_and_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $plan = ReadingPlan::factory()->for($user)->for($book)->create();

        $this->assertTrue($plan->user->is($user));
        $this->assertTrue($plan->book->is($book));
        $this->assertTrue($user->readingPlans->first()->is($plan));
        $this->assertTrue($book->readingPlans->first()->is($plan));
    }

    // 期日・完了日時は日付、状態は Enum として取り出せる
    public function test_attributes_are_cast(): void
    {
        $plan = ReadingPlan::factory()->create([
            'target_date' => '2026-12-31',
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => '2026-12-30 10:00:00',
        ])->fresh();

        $this->assertSame('2026-12-31', $plan->target_date->format('Y-m-d'));
        $this->assertSame(ReadingPlanStatus::Completed, $plan->status);
        $this->assertInstanceOf(Carbon::class, $plan->completed_at);
    }

    // 状態を指定せずに作ると、DB の初期値で進行中になる
    public function test_status_defaults_to_in_progress(): void
    {
        $plan = ReadingPlan::create([
            'user_id' => User::factory()->create()->id,
            'book_id' => Book::factory()->create()->id,
            'target_date' => '2026-12-31',
        ])->fresh();

        $this->assertSame(ReadingPlanStatus::InProgress, $plan->status);
        $this->assertNull($plan->completed_at);
    }

    // 画面に出す状態の名前
    public function test_status_labels(): void
    {
        $this->assertSame('進行中', ReadingPlanStatus::InProgress->label());
        $this->assertSame('完了', ReadingPlanStatus::Completed->label());
        $this->assertSame('期限切れ', ReadingPlanStatus::Expired->label());
    }
}
