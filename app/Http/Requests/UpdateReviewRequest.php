<?php

namespace App\Http\Requests;

/**
 * レビュー更新のリクエスト。
 * ルール・メッセージは投稿時（StoreReviewRequest）と同じなので継承して使う。
 * 本人チェックは ReviewPolicy で行う。
 */
class UpdateReviewRequest extends StoreReviewRequest
{
    //
}
