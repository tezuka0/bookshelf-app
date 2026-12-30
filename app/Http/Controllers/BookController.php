<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * 書籍一覧（/ と /books の両方で表示）。keyword・genre で絞り込み、sort で並び替える。
     *
     * @param  Request  $request  検索条件（keyword・genre・sort）を含むリクエスト
     * @return View 書籍一覧画面
     */
    public function index(Request $request): View
    {
        $books = Book::with('genres')
            ->withAvg('reviews', 'rating')
            // keyword：タイトルか著者名の部分一致
            ->when($request->input('keyword'), function (Builder $query, string $keyword) {
                $query->where(function (Builder $query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('author', 'like', "%{$keyword}%");
                });
            })
            // genre：そのジャンルが付いた書籍だけ
            ->when($request->input('genre'), function (Builder $query, string $genreId) {
                $query->whereHas('genres', fn (Builder $query) => $query->where('genres.id', $genreId));
            })

            // sort：同じ値の書籍があってもページ間で重複・抜けが出ないよう、id でも並べる
            ->tap(function (Builder $query) use ($request) {
                match ($request->input('sort')) {
                    'oldest' => $query->oldest()->orderBy('id'),
                    'title' => $query->orderBy('title')->orderBy('id'),
                    'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('id'),
                    default => $query->latest()->orderByDesc('id'),
                };
            })
            ->paginate(10)
            ->withQueryString();

        $genres = Genre::orderBy('id')->get();

        return view('books.index', compact('books', 'genres'));
    }

    /**
     * 書籍登録フォーム。
     *
     * @return View 書籍登録画面
     */
    public function create(): View
    {
        $genres = Genre::orderBy('id')->get();

        return view('books.create', compact('genres'));
    }

    /**
     * 書籍を登録し、登録した書籍の詳細画面へ戻る。
     *
     * @param  StoreBookRequest  $request  入力チェック済みの書籍情報
     * @return RedirectResponse 書籍詳細画面へのリダイレクト
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $book = DB::transaction(function () use ($request) {
            $book = $request->user()->books()->create($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));

            return $book;
        });

        return redirect()
            ->route('books.show', $book)
            ->with('success', '書籍を登録しました。');
    }

    /**
     * 書籍詳細（レビュー一覧つき）。
     *
     * @param  Book  $book  表示する書籍
     * @return View 書籍詳細画面
     */
    public function show(Book $book): View
    {
        $book->load([
            'genres',
            'reviews' => fn ($query) => $query->latest(),
            'reviews.user',
            'reviews.likedByUsers',
        ]);

        return view('books.show', compact('book'));
    }

    /**
     * 書籍編集フォーム（登録者本人のみ。他人は 403）。
     *
     * @param  Book  $book  編集する書籍
     * @return View 書籍編集画面
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        $genres = Genre::orderBy('id')->get();

        return view('books.edit', compact('book', 'genres'));
    }

    /**
     * 書籍を更新し、書籍詳細画面へ戻る（登録者本人のみ。他人は 403）。
     *
     * @param  UpdateBookRequest  $request  入力チェック済みの書籍情報
     * @param  Book  $book  更新する書籍
     * @return RedirectResponse 書籍詳細画面へのリダイレクト
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        DB::transaction(function () use ($request, $book) {
            $book->update($request->safe()->except('genres'));
            $book->genres()->sync($request->validated('genres'));
        });

        return redirect()
            ->route('books.show', $book)
            ->with('success', '書籍情報を更新しました。');
    }

    /**
     * 書籍を削除し、書籍一覧へ戻る（登録者本人のみ。他人は 403）。
     * ジャンルの紐付け・レビュー・お気に入りは外部キーの cascadeOnDelete で一緒に消える。
     *
     * @param  Book  $book  削除する書籍
     * @return RedirectResponse 書籍一覧画面へのリダイレクト
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()
            ->route('books.index')
            ->with('success', '書籍を削除しました。');
    }
}
