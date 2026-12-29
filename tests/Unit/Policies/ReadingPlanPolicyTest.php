<?php

namespace Tests\Unit\Policies;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Policies\ReadingPlanPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReadingPlanPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 計画した本人が操作したときの、状態ごとの期待する結果
     */
    public static function ownerCases(): array
    {
        return [
            '更新：進行中' => ['update', ReadingPlanStatus::InProgress, true],
            '更新：期限切れ' => ['update', ReadingPlanStatus::Expired, true],
            '更新：完了' => ['update', ReadingPlanStatus::Completed, false],
            '読了する：進行中' => ['complete', ReadingPlanStatus::InProgress, true],
            '読了する：期限切れ' => ['complete', ReadingPlanStatus::Expired, true],
            '読了する：完了' => ['complete', ReadingPlanStatus::Completed, false],
            '削除：進行中' => ['delete', ReadingPlanStatus::InProgress, true],
            '削除：期限切れ' => ['delete', ReadingPlanStatus::Expired, true],
            '削除：完了' => ['delete', ReadingPlanStatus::Completed, true],
        ];
    }

    // 本人は、完了した計画の更新・読了だけができず、ほかはできる
    #[DataProvider('ownerCases')]
    public function test_owner(string $ability, ReadingPlanStatus $status, bool $expected): void
    {
        $owner = User::factory()->create();
        $plan = ReadingPlan::factory()->for($owner)->create(['status' => $status]);

        $this->assertSame($expected, (new ReadingPlanPolicy)->{$ability}($owner, $plan));
    }

    public static function otherUserCases(): array
    {
        $cases = [];
        foreach (['update' => '更新', 'complete' => '読了する', 'delete' => '削除'] as $ability => $abilityLabel) {
            foreach (ReadingPlanStatus::cases() as $status) {
                $cases["{$abilityLabel}：{$status->label()}"] = [$ability, $status];
            }
        }

        return $cases;
    }

    // 他人は、どの状態の計画も更新・読了・削除できない
    #[DataProvider('otherUserCases')]
    public function test_other_user_is_denied(string $ability, ReadingPlanStatus $status): void
    {
        $plan = ReadingPlan::factory()->create(['status' => $status]);
        $otherUser = User::factory()->create();

        $this->assertFalse((new ReadingPlanPolicy)->{$ability}($otherUser, $plan));
    }

    // ReadingPlan と ReadingPlanPolicy が結び付いていて、$user->can() でも同じ結果になる
    public function test_policy_is_used_by_gate(): void
    {
        $owner = User::factory()->create();
        $plan = ReadingPlan::factory()->for($owner)->create(['status' => ReadingPlanStatus::InProgress]);
        $completedPlan = ReadingPlan::factory()->for($owner)->create(['status' => ReadingPlanStatus::Completed]);
        $otherUser = User::factory()->create();

        $this->assertTrue($owner->can('update', $plan));
        $this->assertFalse($owner->can('update', $completedPlan));
        $this->assertFalse($otherUser->can('update', $plan));
    }
}
