<?php

namespace App\Http\Controllers;

use App\Services\ReadingReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * マイ読書レポート（ログインユーザー自身のレビューの集計）を表示する。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  ReadingReportService  $service  レビューを集計するサービス
     * @return View マイ読書レポート画面
     */
    public function index(Request $request, ReadingReportService $service): View
    {
        $stats = $service->build($request->user());

        return view('reports.index', compact('stats'));
    }
}
