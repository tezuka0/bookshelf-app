<?php

namespace App\Notifications;

use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use Illuminate\Notifications\Notification;

/**
 * 読書計画のリマインダー通知（期日の3日前・当日・3日後で共通）
 */
class PlanReminderNotification extends Notification
{
    public function __construct(
        private readonly ReadingPlan $readingPlan,
        private readonly ReminderTiming $timing,
    ) {}

    /**
     * 通知の送り先（notifications テーブルに保存する）。
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * notifications テーブルの data カラムに保存する内容。
     *
     * @return array<string, int|string>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->readingPlan->book->title;

        return [
            'plan_id' => $this->readingPlan->id,
            'book_title' => $bookTitle,
            'timing' => $this->timing->value,
            'title' => $this->timing->title(),
            'body' => $this->timing->body($bookTitle),
        ];
    }
}
