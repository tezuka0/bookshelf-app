<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * ログインユーザーの通知一覧（新しい順）。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @return View 通知一覧画面
     */
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->get();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * 通知を既読にする。自分の通知の中から探すため、他人の通知は 404 になる。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  string  $id  既読にする通知の ID
     * @return RedirectResponse 通知一覧画面へのリダイレクト
     */
    public function read(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return redirect()->route('notifications.index')
            ->with('success', '通知を既読にしました。');
    }
}
