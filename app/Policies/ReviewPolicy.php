<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * レビューの編集・更新：投稿者本人のみ。
     *
     * @param  User  $user  ログインユーザー
     * @param  Review  $review  更新するレビュー
     * @return bool 投稿者本人なら true
     */
    public function update(User $user, Review $review): bool
    {
        // レビューの投稿者本人のみ許可（他人のレビューは 403）
        return $user->id === $review->user_id;
    }

    /**
     * レビューの削除：投稿者本人のみ。
     *
     * @param  User  $user  ログインユーザー
     * @param  Review  $review  削除するレビュー
     * @return bool 投稿者本人なら true
     */
    public function delete(User $user, Review $review): bool
    {
        // レビューの投稿者本人のみ許可（他人のレビューは 403）
        return $user->id === $review->user_id;
    }
}
