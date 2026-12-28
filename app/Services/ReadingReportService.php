<?php

namespace App\Services;

use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

class ReadingReportService
{
    /**
     * ユーザーのレビューを集計し、マイ読書レポートに表示する4種類の統計を返す。
     *
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        // 書籍とジャンルも一緒に読み込み、集計中の N+1 を防ぐ
        $reviews = $user->reviews()
            ->with('book.genres')
            ->latest('id')
            ->get();

        return [
            'summary' => $this->summary($reviews),
            'rating_distribution' => $this->ratingDistribution($reviews),
            'top_rated_books' => $this->topRatedBooks($reviews),
            'genre_ratings' => $this->genreRatings($reviews),
        ];
    }

    /**
     * 基本サマリー（総レビュー数・読了冊数・平均評価）。
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<string, int|float>
     */
    private function summary(Collection $reviews): array
    {
        return [
            'total_reviews' => $reviews->count(),
            'books_read' => $reviews->unique('book_id')->count(),
            'average_rating' => $reviews->avg('rating') ?? 0,
        ];
    }

    /**
     * 評価分布（★1〜★5 の順に並べた件数）。
     *
     * @param  Collection<int, Review>  $reviews
     * @return Collection<int, int>
     */
    private function ratingDistribution(Collection $reviews): Collection
    {
        $counts = $reviews->countBy('rating');

        return collect(range(1, 5))->map(fn (int $rating): int => $counts->get($rating, 0));
    }

    /**
     * 高評価書籍 TOP5（★4以上を、評価の高い順に最大5冊）。
     *
     * @param  Collection<int, Review>  $reviews
     * @return Collection<int, array<string, mixed>>
     */
    private function topRatedBooks(Collection $reviews): Collection
    {
        return $reviews
            ->filter(fn (Review $review): bool => $review->rating >= 4)
            ->sortByDesc('rating')
            // 同じ書籍に複数のレビューがあるときは、評価の高いほうだけを残す
            ->unique('book_id')
            ->take(5)
            ->map(fn (Review $review): array => [
                'id' => $review->book->id,
                'title' => $review->book->title,
                'author' => $review->book->author,
                'rating' => $review->rating,
            ])
            ->values();
    }

    /**
     * ジャンル別評価傾向 TOP5（平均評価の高い順に最大5件）。
     *
     * @param  Collection<int, Review>  $reviews
     * @return Collection<int, array<string, mixed>>
     */
    private function genreRatings(Collection $reviews): Collection
    {
        return $reviews
            // ジャンルが複数ある書籍のレビューは、それぞれのジャンルに数える
            ->flatMap(fn (Review $review): Collection => $review->book->genres->map(fn (Genre $genre): array => [
                'id' => $genre->id,
                'name' => $genre->name,
                'rating' => $review->rating,
            ]))
            ->groupBy('id')
            ->map(fn (Collection $rows): array => [
                'id' => $rows->first()['id'],
                'name' => $rows->first()['name'],
                'count' => $rows->count(),
                'average_rating' => $rows->avg('rating'),
            ])
            // 平均評価が同じなら、レビュー件数の多い順
            ->sortBy([['average_rating', 'desc'], ['count', 'desc']])
            ->take(5)
            ->values();
    }
}
