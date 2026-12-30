<?php

namespace App\Http\Controllers;

use App\Enums\ReadingPlanStatus;
use App\Http\Requests\StoreReadingPlanRequest;
use App\Http\Requests\UpdateReadingPlanRequest;
use App\Models\Book;
use App\Models\ReadingPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReadingPlanController extends Controller
{
    /**
     * ログインユーザーの読書計画の一覧。status で絞り込める。
     *
     * @param  Request  $request  絞り込む状態（status）を含むリクエスト
     * @return View 読書計画一覧画面
     */
    public function index(Request $request): View
    {
        // 状態として正しくない値は null になり、絞り込まずにすべて表示する
        $status = $request->enum('status', ReadingPlanStatus::class);

        $readingPlans = $request->user()
            ->readingPlans()
            ->with('book')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();

        return view('reading-plans.index', [
            'readingPlans' => $readingPlans,
            'currentStatus' => $status?->value,
        ]);
    }

    /**
     * 読書計画の作成フォーム。
     *
     * @return View 読書計画作成画面
     */
    public function create(): View
    {
        $books = Book::orderBy('title')->orderBy('id')->get();

        return view('reading-plans.create', compact('books'));
    }

    /**
     * 読書計画を登録する。
     *
     * @param  StoreReadingPlanRequest  $request  入力チェック済みの書籍と期日
     * @return RedirectResponse 読書計画一覧画面へのリダイレクト
     */
    public function store(StoreReadingPlanRequest $request): RedirectResponse
    {
        $request->user()->readingPlans()->create($request->validated());

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を登録しました。');
    }

    /**
     * 読書計画の編集フォーム（本人のみ。完了した計画は 403）。
     *
     * @param  ReadingPlan  $readingPlan  編集する読書計画
     * @return View 読書計画編集画面
     */
    public function edit(ReadingPlan $readingPlan): View
    {
        $this->authorize('update', $readingPlan);

        return view('reading-plans.edit', compact('readingPlan'));
    }

    /**
     * 期日を更新する（本人のみ。完了した計画は 403）。
     *
     * @param  UpdateReadingPlanRequest  $request  入力チェック済みの期日
     * @param  ReadingPlan  $readingPlan  更新する読書計画
     * @return RedirectResponse 読書計画一覧画面へのリダイレクト
     */
    public function update(UpdateReadingPlanRequest $request, ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('update', $readingPlan);

        // 期日は今日以降なので、期限切れだった計画も進行中に戻す
        $readingPlan->update([
            'target_date' => $request->validated('target_date'),
            'status' => ReadingPlanStatus::InProgress,
        ]);

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を更新しました。');
    }

    /**
     * 読書計画を読了にする（本人のみ。完了した計画は 403）。
     *
     * @param  ReadingPlan  $readingPlan  読了にする読書計画
     * @return RedirectResponse 読書計画一覧画面へのリダイレクト
     */
    public function complete(ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('complete', $readingPlan);

        $readingPlan->update([
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => now(),
        ]);

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を完了しました。');
    }

    /**
     * 読書計画と、その計画のリマインダー通知を削除する（本人のみ）。
     *
     * @param  ReadingPlan  $readingPlan  削除する読書計画
     * @return RedirectResponse 読書計画一覧画面へのリダイレクト
     */
    public function destroy(ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('delete', $readingPlan);

        // 通知には外部キーがなく自動では消えないため、計画と一緒に削除する
        DB::transaction(function () use ($readingPlan): void {
            $readingPlan->user->notifications()
                ->where('data->plan_id', $readingPlan->id)
                ->delete();

            $readingPlan->delete();
        });

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を削除しました。');
    }
}
