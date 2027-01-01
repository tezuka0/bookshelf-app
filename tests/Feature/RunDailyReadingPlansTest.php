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
    // バッチ（複数の計画が混ざった状態）
    // ---------------------------------------------------------------

    // 状態・期日・ユーザーが混ざっていても、1回の実行でそれぞれ正しく処理される
    public function test_batch_handles_mixed_plans_in_one_run(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $create = fn (User $user, string $targetDate, ReadingPlanStatus $status): ReadingPlan => ReadingPlan::factory()
            ->for($user)
            ->create(['target_date' => $targetDate, 'status' => $status]);

        // 自分の計画（今日は 2026-01-10）
        $threeDaysBefore = $create($user, '2026-01-13', ReadingPlanStatus::InProgress);  // 3日前の通知
        $dueToday = $create($user, '2026-01-10', ReadingPlanStatus::InProgress);         // 当日の通知、進行中のまま
        $expiresAndNotified = $create($user, '2026-01-07', ReadingPlanStatus::InProgress); // 期限切れになり、3日後の通知
        $expiresOnly = $create($user, '2026-01-09', ReadingPlanStatus::InProgress);      // 期限切れになるが、通知なし
        $completed = $create($user, '2026-01-13', ReadingPlanStatus::Completed);         // 3日前に当たるが完了なので何もしない
        $alreadyExpired = $create($user, '2026-01-05', ReadingPlanStatus::Expired);      // 何もしない

        // 他人の計画
        $otherDueToday = $create($otherUser, '2026-01-10', ReadingPlanStatus::InProgress);     // 当日の通知
        $otherExpired = $create($otherUser, '2026-01-07', ReadingPlanStatus::Expired);         // 3日後の通知
        $otherCompleted = $create($otherUser, '2026-01-07', ReadingPlanStatus::Completed);     // 3日後に当たるが完了なので何もしない

        $this->artisan('reading-plans:run-daily')
            ->expectsOutput('期限切れに変更：2件 / 通知を送信：5件')
            ->assertSuccessful();

        // 状態：期日を過ぎた進行中の2件だけが期限切れになる
        $this->assertSame(ReadingPlanStatus::InProgress, $threeDaysBefore->fresh()->status);
        $this->assertSame(ReadingPlanStatus::InProgress, $dueToday->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $expiresAndNotified->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $expiresOnly->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Completed, $completed->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $alreadyExpired->fresh()->status);
        $this->assertSame(ReadingPlanStatus::InProgress, $otherDueToday->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Expired, $otherExpired->fresh()->status);
        $this->assertSame(ReadingPlanStatus::Completed, $otherCompleted->fresh()->status);

        // 通知：計画 ID => タイミング が、それぞれの計画の持ち主にだけ届く
        $this->assertSame([
            $threeDaysBefore->id => 'three_days_before',
            $dueToday->id => 'on_due_date',
            $expiresAndNotified->id => 'three_days_after',
        ], $this->sentTimings($user));
        $this->assertSame([
            $otherDueToday->id => 'on_due_date',
            $otherExpired->id => 'three_days_after',
        ], $this->sentTimings($otherUser));
    }

    // 毎日1回ずつ実行しても、1つの計画に届く通知は、3つのタイミングで1回ずつになる
    public function test_each_reminder_is_sent_once_when_run_every_day(): void
    {
        $plan = ReadingPlan::factory()->create(['target_date' => '2026-01-15']);
        $sent = [];

        // 期日の5日前（1/10）から、5日後（1/20）まで
        foreach (range(10, 20) as $day) {
            $this->travelTo(Carbon::parse("2026-01-{$day} 20:00:00"));
            $this->artisan('reading-plans:run-daily')->assertSuccessful();

            $timings = $plan->user->notifications()->whereDate('created_at', today())->get()->pluck('data.timing')->all();
            if ($timings !== []) {
                $sent[$day] = $timings;
            }
        }

        $this->assertSame([
            12 => ['three_days_before'],
            15 => ['on_due_date'],
            18 => ['three_days_after'],
        ], $sent);
        $this->assertSame(ReadingPlanStatus::Expired, $plan->fresh()->status);
    }

    /**
     * ユーザーに届いた通知を、計画 ID => タイミング の形（計画 ID 順）で返す。
     *
     * @return array<int, string>
     */
    private function sentTimings(User $user): array
    {
        return $user->notifications()->get()
            ->mapWithKeys(fn ($notification) => [$notification->data['plan_id'] => $notification->data['timing']])
            ->sortKeys()
            ->all();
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
