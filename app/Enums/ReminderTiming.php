<?php

namespace App\Enums;

/**
 * リマインダー通知を送るタイミング
 */
enum ReminderTiming: string
{
    case ThreeDaysBefore = 'three_days_before';
    case OnDueDate = 'on_due_date';
    case ThreeDaysAfter = 'three_days_after';

    /**
     * 通知のタイトルを返す
     */
    public function title(): string
    {
        return match ($this) {
            self::ThreeDaysBefore => '期日の3日前です',
            self::OnDueDate => '今日が期日です',
            self::ThreeDaysAfter => '期日を3日過ぎました',
        };
    }

    /**
     * 通知の本文を返す
     */
    public function body(string $bookTitle): string
    {
        return match ($this) {
            self::ThreeDaysBefore => "「{$bookTitle}」の期日まであと3日です。",
            self::OnDueDate => "「{$bookTitle}」の期日は今日です。",
            self::ThreeDaysAfter => "「{$bookTitle}」は期限切れです。期日を変更すると、進行中に戻せます。",
        };
    }
}
