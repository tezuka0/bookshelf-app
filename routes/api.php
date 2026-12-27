<?php

use App\Http\Controllers\Api\V1\BookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// 公開 API v1（ルート名は Web の books.* と重ならないよう api.v1. を付ける）
Route::prefix('v1')->name('api.v1.')->group(function () {
    // 読み取り系：認証なし
    Route::apiResource('books', BookController::class)->only(['index', 'show']);

    // 書き込み系：Sanctum のトークン認証が必要
    Route::apiResource('books', BookController::class)->only(['store', 'update', 'destroy'])->middleware('auth:sanctum');
});
