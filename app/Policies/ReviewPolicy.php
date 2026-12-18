<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Review $review): bool
    {
        // レビューの投稿者本人のみ許可（他人のレビューは 403）
        return $user->id === $review->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Review $review): bool
    {
        // レビューの投稿者本人のみ許可（他人のレビューは 403）
        return $user->id === $review->user_id;
    }
}
