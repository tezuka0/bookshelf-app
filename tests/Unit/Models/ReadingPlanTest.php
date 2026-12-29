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

    // inProgress：進行中の計画だけに絞り込む
    public function test_scope_in_progress(): void
    {
        $plan = ReadingPlan::factory()->create(['status' => ReadingPlanStatus::InProgress]);
        ReadingPlan::factory()->create(['status' => ReadingPlanStatus::Completed]);
        ReadingPlan::factory()->create(['status' => ReadingPlanStatus::Expired]);

        $this->assertSame([$plan->id], ReadingPlan::inProgress()->pluck('id')->all());
    }

    // overdue：期日を過ぎた、進行中の計画だけに絞り込む（当日は含めない）
    public function test_scope_overdue(): void
    {
        $this->travelTo(Carbon::parse('2026-01-10 20:00:00'));
        $plan = ReadingPlan::factory()->create(['target_date' => '2026-01-09']);
        ReadingPlan::factory()->create(['target_date' => '2026-01-10']);
        ReadingPlan::factory()->create(['target_date' => '2026-01-09', 'status' => ReadingPlanStatus::Completed]);

        $this->assertSame([$plan->id], ReadingPlan::overdue()->pluck('id')->all());
    }

    // dueOn：期日が指定した日の計画だけに絞り込む（時刻が付いた日時を渡しても、日付で比べる）
    public function test_scope_due_on(): void
    {
        ReadingPlan::factory()->create(['target_date' => '2026-01-09']);
        $plan = ReadingPlan::factory()->create(['target_date' => '2026-01-10']);
        ReadingPlan::factory()->create(['target_date' => '2026-01-11']);

        $this->assertSame([$plan->id], ReadingPlan::dueOn(Carbon::parse('2026-01-10 20:00:00'))->pluck('id')->all());
    }

    // 画面に出す状態の名前
    public function test_status_labels(): void
    {
        $this->assertSame('進行中', ReadingPlanStatus::InProgress->label());
        $this->assertSame('完了', ReadingPlanStatus::Completed->label());
        $this->assertSame('期限切れ', ReadingPlanStatus::Expired->label());
    }
}
