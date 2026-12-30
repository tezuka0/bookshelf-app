<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    /** 一覧の既定の件数（per_page がないとき） */
    private const DEFAULT_PER_PAGE = 20;

    /**
     * 書籍一覧を返す。keyword・genre_id で絞り込み、per_page で件数を変えられる。
     *
     * @param  IndexBookRequest  $request  入力チェック済みの検索条件（keyword・genre_id・page・per_page）
     * @return AnonymousResourceCollection 書籍一覧の JSON（data・links・meta）
     */
    public function index(IndexBookRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $books = Book::query()
            ->with('genres')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            // keyword：タイトルか著者名の部分一致
            ->when($validated['keyword'] ?? null, function (Builder $query, string $keyword) {
                $query->where(function (Builder $query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('author', 'like', "%{$keyword}%");
                });
            })
            // genre_id：そのジャンルが付いた書籍だけ
            ->when($validated['genre_id'] ?? null, function (Builder $query, int|string $genreId) {
                $query->whereHas('genres', fn (Builder $query) => $query->where('genres.id', $genreId));
            })
            // 登録日時が同じ書籍があってもページ間で重複・抜けが出ないよう、id でも並べる
            ->latest()
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();

        return BookResource::collection($books);
    }

    /**
     * 書籍を登録する（201）。
     *
     * @param  StoreBookRequest  $request  入力チェック済みの書籍情報
     * @return JsonResponse 登録した書籍の JSON（201）
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $book = DB::transaction(function () use ($request, $validated) {
            // 登録者は、トークンのユーザーにする
            $book = $request->user()->books()->create(Arr::except($validated, 'genres'));
            $book->genres()->sync($validated['genres']);

            return $book;
        });

        return (new BookResource($this->loadForResource($book)))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * 書籍1件を、ジャンル・レビュー（投稿者つき）付きで返す。
     *
     * @param  Book  $book  取得する書籍
     * @return BookResource レビューを含む書籍の JSON
     */
    public function show(Book $book): BookResource
    {
        $book->load(['genres', 'reviews.user']);

        return new BookResource($this->loadForResource($book));
    }

    /**
     * 書籍を更新する（200）。
     *
     * @param  UpdateBookRequest  $request  入力チェック済みの書籍情報
     * @param  Book  $book  更新する書籍
     * @return BookResource 更新した書籍の JSON
     */
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->authorize('update', $book);

        $validated = $request->validated();

        DB::transaction(function () use ($book, $validated) {
            $book->update(Arr::except($validated, 'genres'));
            $book->genres()->sync($validated['genres']);
        });

        return new BookResource($this->loadForResource($book));
    }

    /**
     * 書籍を削除する（204）。レビュー・ジャンルの紐付けなどは cascade で消える。
     *
     * @param  Book  $book  削除する書籍
     * @return Response 本文なしのレスポンス（204）
     */
    public function destroy(Book $book): Response
    {
        $this->authorize('delete', $book);

        $book->delete();

        return response()->noContent();
    }

    /**
     * BookResource が使うジャンル・平均評価・レビュー件数を読み込む。
     *
     * @param  Book  $book  関連データを読み込む書籍
     * @return Book 関連データを読み込んだ書籍
     */
    private function loadForResource(Book $book): Book
    {
        return $book->load('genres')
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');
    }
}
