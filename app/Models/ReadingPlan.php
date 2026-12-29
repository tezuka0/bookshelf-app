<?php

namespace App\Models;

use App\Enums\ReadingPlanStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'book_id',
        'target_date',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'target_date' => 'date',
        'status' => ReadingPlanStatus::class,
        'completed_at' => 'datetime',
    ];

    /**
     * 計画を立てたユーザー（reading_plans.user_id -> users.id）のリレーション
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 計画の対象書籍（reading_plans.book_id -> books.id）のリレーション
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * 進行中の計画に絞り込む。
     */
    public function scopeInProgress(Builder $query): void
    {
        $query->where('status', ReadingPlanStatus::InProgress);
    }

    /**
     * 期日を過ぎた、進行中の計画に絞り込む（期日の当日は含めない）。
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->inProgress()->where('target_date', '<', today());
    }

    /**
     * 期日が指定した日の計画に絞り込む。
     */
    public function scopeDueOn(Builder $query, CarbonInterface $date): void
    {
        $query->where('target_date', $date->copy()->startOfDay());
    }
}
