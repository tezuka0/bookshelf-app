<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RunDailyReadingPlansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // バッチが動く時刻（2026-01-10 の 20:00）に固定する
        $this->travelTo(Carbon::parse('2026-01-10 20:00:00'));
    }

    // ---------------------------------------------------------------
    // 自動失効
    // ---------------------------------------------------------------

    /**
     * @return array<string, array{string, ReadingPlanStatus, ReadingPlanStatus}>
     */
    public static function expirationProvider(): array
    {
        return [
            '期日が昨日の進行中は、期限切れになる' => ['2026-01-09', ReadingPlanStatus::InProgress, ReadingPlanStatus::Expired],
            '期日が今日の進行中は、変わらない' => ['2026-01-10', ReadingPlanStatus::InProgress, ReadingPlanStatus::InProgress],
            '期日が明日の進行中は、変わらない' => ['2026-01-11', ReadingPlanStatus::InProgress, ReadingPlanStatus::InProgress],
            '期日が昨日の完了は、変わらない' => ['2026-01-09', ReadingPlanStatus::Completed, ReadingPlanStatus::Completed],
        ];
    }

    // 期日を過ぎた進行中の計画だけが、期限切れになる
    #[DataProvider('expirationProvider')]
    public function test_only_overdue_in_progress_plans_expire(
        string $targetDate,
        ReadingPlanStatus $before,
        ReadingPlanStatus $after,
    ): void {
        $plan = ReadingPlan::factory()->create(['target_date' => $targetDate, 'status' => $before]);

        $this->artisan('reading-plans:run-daily')->assertSuccessful();

        $this->assertSame($after, $plan->fresh()->status);
    }

    // ---------------------------------------------------------------
    // リマインダー通知
    // ---------------------------------------------------------------

    /**
     * @return array<string, array{string, ReadingPlanStatus, string, string, string}>
     */
    public static function reminderProvider(): array
    {
        return [
            '3日前' => [
                '2026-01-13', ReadingPlanStatus::InProgress,
                'three_days_before', '期日の3日前です', '「テスト本」の期日まであと3日です。',
            ],
            '当日' => [
                '2026-01-10', ReadingPlanStatus::InProgress,
                'on_due_date', '今日が期日です', '「テスト本」の期日は今日です。',
            ],
            '3日後（期限切れ）' => [
                '2026-01-07', ReadingPlanStatus::Expired,
                'three_days_after', '期日を3日過ぎました', '「テスト本」は期限切れです。期日を変更すると、進行中に戻せます。',
            ],
            '3日後（同じ実行で期限切れになる）' => [
                '2026-01-07', ReadingPlanStatus::InProgress,
                'three_days_after', '期日を3日過ぎました', '「テスト本」は期限切れです。期日を変更すると、進行中に戻せます。',
            ],
        ];
    }

    // 3つのタイミングで、計画した本人だけに通知が1件届く
    #[DataProvider('reminderProvider')]
    public function test_reminder_is_sent(
        string $targetDate,
        ReadingPlanStatus $status,
        string $timing,
        string $title,
        string $body,
    ): void {
        $plan = ReadingPlan::factory()->create(['target_date' => $targetDate, 'status' => $status]);
        $plan->book->update(['title' => 'テスト本']);
        $other = User::factory()->create();

        $this->artisan('reading-plans:run-daily')->assertSuccessful();

        $this->assertCount(1, $plan->user->notifications);
        $this->assertCount(0, $other->notifications);
        $this->assertEquals([
            'plan_id' => $plan->id,
            'book_title' => 'テスト本',
            'timing' => $timing,
            'title' => $title,
            'body' => $body,
        ], $plan->user->notifications->first()->data);
    }

    /**
     * @return array<string, array{string, ReadingPlanStatus}>
     */
    public static function noReminderProvider(): array
    {
        return [
            '期日が2日後' => ['2026-01-12', ReadingPlanStatus::InProgress],
            '期日が4日後' => ['2026-01-14', ReadingPlanStatus::InProgress],
            '期日が昨日' => ['2026-01-09', ReadingPlanStatus::InProgress],
            '期日が4日前' => ['2026-01-06', ReadingPlanStatus::Expired],
            '3日前だが完了' => ['2026-01-13', ReadingPlanStatus::Completed],
            '当日だが完了' => ['2026-01-10', ReadingPlanStatus::Completed],
            '3日後だが完了' => ['2026-01-07', ReadingPlanStatus::Completed],
        ];
    }

    // タイミングが違う計画と、完了した計画には、通知を送らない
    #[DataProvider('noReminderProvider')]
    public function test_reminder_is_not_sent(string $targetDate, ReadingPlanStatus $status): void
    {
        ReadingPlan::factory()->create(['target_date' => $targetDate, 'status' => $status]);

        $this->artisan('reading-plans:run-daily')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);
    }

    // ---------------------------------------------------------------
    // Schedule
    // ---------------------------------------------------------------

    // 毎日 20:00 に実行されるように登録されている
    public function test_command_is_scheduled_daily_at_20(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'reading-plans:run-daily'));

        $this->assertNotNull($event);
        $this->assertSame('0 20 * * *', $event->expression);
    }
}
