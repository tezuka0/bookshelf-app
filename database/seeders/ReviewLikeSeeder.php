<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    // 1件のレビューに付けるいいねの最大数（シーディング要件：0〜3人）
    private const MAX_LIKES_PER_REVIEW = 3;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userIds = User::orderBy('id')->pluck('id');

        // 再実行しても同じ結果になるよう、乱数ではなくレビューの並び順から決める
        Review::orderBy('id')->get()->each(function (Review $review, int $index) use ($userIds) {
            // 自分のレビューにはいいねしない
            $candidates = $userIds->reject(fn (int $id) => $id === $review->user_id)->values();

            // いいね数は 0〜3 を順に割り当て、誰がいいねするかもレビューごとにずらす
            $likeCount = $index % (self::MAX_LIKES_PER_REVIEW + 1);
            $offset = $index % $candidates->count();

            $likerIds = $candidates
                ->slice($offset)
                ->concat($candidates->take($offset))
                ->take($likeCount);

            $review->likedByUsers()->syncWithoutDetaching($likerIds);
        });
    }
}
