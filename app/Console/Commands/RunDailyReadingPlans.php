<?php

namespace App\Console\Commands;

use App\Enums\ReadingPlanStatus;
use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use App\Notifications\PlanReminderNotification;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RunDailyReadingPlans extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reading-plans:run-daily';

    /**
     * @var string
     */
    protected $description = '期日を過ぎた読書計画を期限切れにし、リマインダー通知を送る';

    /**
     * 期限切れへの変更を先に行う（期日から3日たった計画にも、同じ実行の中で通知を送るため）。
     */
    public function handle(): int
    {
        $expiredCount = ReadingPlan::overdue()->update(['status' => ReadingPlanStatus::Expired]);

        $sentCount = $this->sendReminders(ReminderTiming::ThreeDaysBefore, today()->addDays(3), ReadingPlanStatus::InProgress)
            + $this->sendReminders(ReminderTiming::OnDueDate, today(), ReadingPlanStatus::InProgress)
            + $this->sendReminders(ReminderTiming::ThreeDaysAfter, today()->subDays(3), ReadingPlanStatus::Expired);

        $this->info("期限切れに変更：{$expiredCount}件 / 通知を送信：{$sentCount}件");

        return self::SUCCESS;
    }

    /**
     * 期日と状態が一致する計画のユーザーに通知を送り、送った件数を返す。
     */
    private function sendReminders(ReminderTiming $timing, CarbonInterface $targetDate, ReadingPlanStatus $status): int
    {
        $readingPlans = ReadingPlan::dueOn($targetDate)
            ->where('status', $status)
            ->with(['user', 'book'])
            ->get();

        $readingPlans->each(function (ReadingPlan $readingPlan) use ($timing): void {
            Notification::send($readingPlan->user, new PlanReminderNotification($readingPlan, $timing));
        });

        return $readingPlans->count();
    }
}
