<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * 公開APIで書籍が見つからない場合は、JSON形式で404エラーを返す。
     */
    public function render($request, Throwable $e): Response
    {
        if ($e instanceof ModelNotFoundException && $request->is('api/*')) {
            return response()->json(['error' => '書籍が見つかりませんでした。'], 404);
        }

        return parent::render($request, $e);
    }

    /**
     * 公開API（api/*）では、Accept ヘッダーがなくても例外を JSON で返す。
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }
}
