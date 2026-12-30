<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    /**
     * 書籍の編集・更新：登録者本人のみ。
     *
     * @param  User  $user  ログインユーザー
     * @param  Book  $book  更新する書籍
     * @return bool 登録者本人なら true
     */
    public function update(User $user, Book $book): bool
    {
        // 書籍の登録者本人のみ許可（他人の書籍は 403）
        return $user->id === $book->user_id;
    }

    /**
     * 書籍の削除：登録者本人のみ。
     *
     * @param  User  $user  ログインユーザー
     * @param  Book  $book  削除する書籍
     * @return bool 登録者本人なら true
     */
    public function delete(User $user, Book $book): bool
    {
        // 書籍の登録者本人のみ許可（他人の書籍は 403）
        return $user->id === $book->user_id;
    }
}
