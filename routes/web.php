<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\IsbnSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReadingPlanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// ---------------------------------------------------------------
// 公開（ログイン不要）
// ---------------------------------------------------------------

// トップ（書籍一覧）
Route::get('/', [BookController::class, 'index']);

// 書籍一覧・詳細
// {book} は数字のみ受け付け、/books/create などが show に流れないようにする
Route::resource('books', BookController::class)
    ->only(['index', 'show'])
    ->where(['book' => '[0-9]+']);

// ランキング
Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');

// ---------------------------------------------------------------
// 認証（ログイン必須）
// ---------------------------------------------------------------

Route::middleware('auth')->group(function () {
    // 書籍の登録・編集・削除
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // ISBN 検索（書籍の登録・編集フォームの自動入力）
    Route::get('/books/isbn/{isbn}', [IsbnSearchController::class, 'show'])->name('books.isbn');

    // レビューの投稿（書籍にひも付く）
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    // レビューの編集・更新・削除
    Route::resource('reviews', ReviewController::class)->only(['edit', 'update', 'destroy']);

    // レビューへのいいね（付ける／外す）
    Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])->name('reviews.like');

    // お気に入り一覧・お気に入り登録（付ける／外す）
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    // ジャンル管理
    Route::resource('genres', GenreController::class);

    // マイ読書レポート
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // 読書計画
    Route::resource('reading-plans', ReadingPlanController::class)->except('show');
    Route::post('/reading-plans/{reading_plan}/complete', [ReadingPlanController::class, 'complete'])->name('reading-plans.complete');

    // 通知の一覧・既読
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
});
