<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{
    /**
     * レビューへのいいねを付ける／外す。
     * belongsToMany（User::likedReviews）の toggle() で切り替えるので、
     * ログインユーザー本人の分だけが操作される。
     * フラッシュメッセージは出さず、ボタン表示の変化で示して元の画面に戻る。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  Review  $review  いいねを切り替えるレビュー
     * @return RedirectResponse 元の画面へのリダイレクト
     */
    public function toggle(Request $request, Review $review): RedirectResponse
    {
        $request->user()->likedReviews()->toggle($review);

        return back();
    }
}
