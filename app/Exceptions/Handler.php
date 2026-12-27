<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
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
     * 公開APIでは、書籍が見つからない場合は404、権限がない場合は403をJSON形式で返す。
     */
    public function render($request, Throwable $e): Response
    {
        if ($e instanceof ModelNotFoundException && $request->is('api/*')) {
            return response()->json(['error' => '書籍が見つかりませんでした。'], 404);
        }

        if ($e instanceof AuthorizationException && $request->is('api/*')) {
            return response()->json(['error' => 'この操作を実行する権限がありません。'], 403);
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
