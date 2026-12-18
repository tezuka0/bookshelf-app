<?php

namespace App\Http\Controllers;

use App\Models\Book;

class FavoriteController extends Controller
{
    /**
     * ログインユーザーのお気に入り一覧を表示する。
     */
    public function index()
    {
        //
    }

    /**
     * 書籍のお気に入りを付ける／外す。
     */
    public function toggle(Book $book)
    {
        //
    }
}
