<?php

namespace Database\Seeders;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReadingPlanSeeder extends Seeder
{
    /**
     * 読書計画を6件投入する。いつ実行しても同じ動作を確認できるよう、期日は今日を基準に決める。
     */
    public function run(): void
    {
        $yamada = User::where('email', 'yamada@example.com')->firstOrFail();
        $suzuki = User::where('email', 'suzuki@example.com')->firstOrFail();

        $plans = [
            // 1. 3日前のリマインダーの対象
            [
                'user_id' => $yamada->id,
                'isbn' => '9784101010014', // 吾輩は猫である
                'target_date' => Carbon::today()->addDays(3),
                'status' => ReadingPlanStatus::InProgress,
            ],
            // 2. 当日のリマインダーの対象
            [
                'user_id' => $yamada->id,
                'isbn' => '9784422100524', // 人を動かす
                'target_date' => Carbon::today(),
                'status' => ReadingPlanStatus::InProgress,
            ],
            // 3. バッチで期限切れになり、3日後のリマインダーも届く
            [
                'user_id' => $yamada->id,
                'isbn' => '9784873115658', // リーダブルコード
                'target_date' => Carbon::today()->subDays(3),
                'status' => ReadingPlanStatus::InProgress,
            ],
            // 4. リマインダーの対象外
            [
                'user_id' => $yamada->id,
                'isbn' => '9784863940246', // 7つの習慣
                'target_date' => Carbon::today()->addDays(7),
                'status' => ReadingPlanStatus::InProgress,
            ],
            // 5. 完了済み
            [
                'user_id' => $yamada->id,
                'isbn' => '9784101010021', // 坊っちゃん
                'target_date' => Carbon::today()->subDays(10),
                'status' => ReadingPlanStatus::Completed,
                'completed_at' => Carbon::today()->subDays(5),
            ],
            // 6. 他人の計画（山田太郎でログインして /reading-plans/6/edit を開くと 403）
            [
                'user_id' => $suzuki->id,
                'isbn' => '9784309226712', // サピエンス全史
                'target_date' => Carbon::today()->addDays(5),
                'status' => ReadingPlanStatus::InProgress,
            ],
        ];

        foreach ($plans as $plan) {
            ReadingPlan::create([
                'user_id' => $plan['user_id'],
                'book_id' => Book::where('isbn', $plan['isbn'])->firstOrFail()->id,
                'target_date' => $plan['target_date'],
                'status' => $plan['status'],
                'completed_at' => $plan['completed_at'] ?? null,
            ]);
        }
    }
}
