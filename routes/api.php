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
    Route::apiResource('books', BookController::class);
});
