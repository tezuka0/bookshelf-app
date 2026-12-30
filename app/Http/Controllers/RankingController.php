<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\View\View;

class RankingController extends Controller
{
    /**
     * 書籍の評価ランキング TOP 10 を表示する。
     *
     * @return View ランキング画面
     */
    public function index(): View
    {
        $rankedBooks = Book::query()
            // レビューのある書籍だけに絞る
            ->has('reviews')
            // 平均評価（reviews_avg_rating）とレビュー件数（reviews_count）を集計
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            // 平均評価の高い順、同点ならレビュー件数の多い順
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            // TOP 10 固定で Blade に links() がないため paginate ではなく limit で取得
            ->limit(10)
            ->get();

        return view('ranking.index', compact('rankedBooks'));
    }
}
