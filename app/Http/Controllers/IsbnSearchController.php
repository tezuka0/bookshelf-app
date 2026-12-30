<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IsbnSearchController extends Controller
{
    /** Google Books API から正常な応答がなかったときの文言 */
    private const API_ERROR_MESSAGE = '書籍情報の取得に失敗しました。時間をおいて再度お試しください。';

    /**
     * ISBN で Google Books API を検索し、書籍情報を JSON で返す（登録・編集フォームの自動入力用）。
     *
     * @param  string  $isbn  検索する ISBN（13桁の数字）
     * @return JsonResponse 書籍情報、またはエラーメッセージ（422・404・502）
     */
    public function show(string $isbn): JsonResponse
    {
        if (! preg_match('/\A[0-9]{13}\z/', $isbn)) {
            return response()->json(['error' => 'ISBNは13桁の数字で入力してください。'], 422);
        }

        try {
            $response = Http::timeout(10)->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => "isbn:{$isbn}",
                'key' => config('services.google_books.key'),
            ]);
        } catch (ConnectionException) {
            // 例外のメッセージには API キー入りの URL が含まれるため、ログには残さない
            Log::warning('Google Books API に接続できませんでした。');

            return response()->json(['error' => self::API_ERROR_MESSAGE], 502);
        }

        if ($response->failed()) {
            Log::warning('Google Books API がエラーを返しました。', ['status' => $response->status()]);

            return response()->json(['error' => self::API_ERROR_MESSAGE], 502);
        }

        // Google は別の書籍を返すことがあるため、ISBN が一致する書籍だけを使う
        $item = collect($response->json('items'))->first(fn (array $item): bool => in_array(
            $isbn,
            array_column($item['volumeInfo']['industryIdentifiers'] ?? [], 'identifier'),
            true
        ));

        if ($item === null) {
            return response()->json(['error' => '該当する書籍が見つかりませんでした。'], 404);
        }

        $info = $item['volumeInfo'];

        return response()->json([
            'title' => $info['title'] ?? null,
            'author' => implode('、', $info['authors'] ?? []),
            'published_date' => $info['publishedDate'] ?? null,
            'description' => $info['description'] ?? null,
            // http の画像は https のページで表示されないことがあるため、https にそろえる
            'image_url' => str_replace('http://', 'https://', $info['imageLinks']['thumbnail'] ?? ''),
        ]);
    }
}
