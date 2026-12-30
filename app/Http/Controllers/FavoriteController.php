<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * ログインユーザーのお気に入り一覧を表示する（お気に入りした新しい順）。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @return View お気に入り一覧画面
     */
    public function index(Request $request): View
    {
        $books = $request->user()
            ->favoriteBooks()
            // 日時が同じ書籍があってもページ間で重複・抜けが出ないよう、id でも並べる
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('books.id')
            ->paginate(10);

        return view('favorites.index', compact('books'));
    }

    /**
     * 書籍のお気に入りを付ける／外す。
     * belongsToMany（User::favoriteBooks）の toggle() で切り替えるので、
     * ログインユーザー本人の分だけが操作される。
     * フラッシュメッセージは出さず、ボタン表示の変化で示して元の画面に戻る。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  Book  $book  お気に入りを切り替える書籍
     * @return RedirectResponse 元の画面へのリダイレクト
     */
    public function toggle(Request $request, Book $book): RedirectResponse
    {
        $request->user()->favoriteBooks()->toggle($book);

        return back();
    }
}
