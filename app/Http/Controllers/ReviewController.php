<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * レビューを投稿し、書籍詳細画面へ戻る。
     * バリデーションエラー時は FormRequest により入力を保持して書籍詳細へ戻る。
     *
     * @param  StoreReviewRequest  $request  入力チェック済みの評価とコメント
     * @param  Book  $book  レビューする書籍
     * @return RedirectResponse 書籍詳細画面へのリダイレクト
     */
    public function store(StoreReviewRequest $request, Book $book): RedirectResponse
    {
        $book->reviews()->create([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'レビューを投稿しました。');
    }

    /**
     * レビュー編集フォーム（投稿者本人のみ。他人は 403）。
     *
     * @param  Review  $review  編集するレビュー
     * @return View レビュー編集画面
     */
    public function edit(Review $review): View
    {
        $this->authorize('update', $review);

        $review->load('book');

        return view('reviews.edit', compact('review'));
    }

    /**
     * レビューを更新し、書籍詳細画面へ戻る（投稿者本人のみ。他人は 403）。
     *
     * @param  UpdateReviewRequest  $request  入力チェック済みの評価とコメント
     * @param  Review  $review  更新するレビュー
     * @return RedirectResponse 書籍詳細画面へのリダイレクト
     */
    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $review->update($request->validated());

        return redirect()
            ->route('books.show', $review->book_id)
            ->with('success', 'レビューを更新しました。');
    }

    /**
     * レビューを削除し、書籍詳細画面へ戻る（投稿者本人のみ。他人は 403）。
     * いいね（review_likes）は外部キーの cascadeOnDelete で一緒に消える。
     *
     * @param  Review  $review  削除するレビュー
     * @return RedirectResponse 書籍詳細画面へのリダイレクト
     */
    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $review->delete();

        return redirect()
            ->route('books.show', $review->book_id)
            ->with('success', 'レビューを削除しました。');
    }
}
