<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * 公開 API の書籍レスポンス（一覧と詳細で共通）。
 *
 * average_rating・review_count は、取得時に withAvg('reviews', 'rating') と
 * withCount('reviews') で集計しておくこと。
 */
class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            // タイムゾーン変換で日付がずれないよう、Y-m-d の文字列で返す
            'published_date' => $this->published_date
                ? Carbon::parse($this->published_date)->format('Y-m-d')
                : null,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'genres' => $this->whenLoaded('genres', fn () => $this->genres->map(fn ($genre) => [
                'id' => $genre->id,
                'name' => $genre->name,
            ])),
            // レビューがない書籍は null
            'average_rating' => $this->reviews_avg_rating !== null
                ? round((float) $this->reviews_avg_rating, 1)
                : null,
            'review_count' => (int) $this->reviews_count,
            // レビューは詳細 API で読み込んだときだけ含める
            'reviews' => $this->whenLoaded('reviews', fn () => $this->reviews->map(fn ($review) => [
                'id' => $review->id,
                'user_name' => $review->relationLoaded('user') ? $review->user->name : null,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ])),
        ];
    }
}
