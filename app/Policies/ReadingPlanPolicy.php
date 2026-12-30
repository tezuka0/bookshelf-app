<?php

namespace App\Policies;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\User;

class ReadingPlanPolicy
{
    /**
     * 編集・更新：計画した本人のみ。完了した計画は編集できない。
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  更新する読書計画
     * @return bool 本人の計画で、完了していなければ true
     */
    public function update(User $user, ReadingPlan $readingPlan): bool
    {
        return $user->id === $readingPlan->user_id
            && $readingPlan->status !== ReadingPlanStatus::Completed;
    }

    /**
     * 読了：計画した本人のみ。完了した計画は、もう一度読了にできない。
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  読了にする読書計画
     * @return bool 本人の計画で、完了していなければ true
     */
    public function complete(User $user, ReadingPlan $readingPlan): bool
    {
        return $user->id === $readingPlan->user_id
            && $readingPlan->status !== ReadingPlanStatus::Completed;
    }

    /**
     * 削除：計画した本人のみ。
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  削除する読書計画
     * @return bool 本人の計画なら true
     */
    public function delete(User $user, ReadingPlan $readingPlan): bool
    {
        return $user->id === $readingPlan->user_id;
    }
}
