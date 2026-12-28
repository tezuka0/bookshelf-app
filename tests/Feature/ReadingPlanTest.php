<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // いつ実行しても同じ結果になるように、今日を 2026-01-10 に固定する
        $this->travelTo(Carbon::parse('2026-01-10 12:00:00'));

        $this->user = User::factory()->create();
    }

    // ---------------------------------------------------------------
    // ゲスト
    // ---------------------------------------------------------------

    // ゲストは、どの操作でも /login へ移動する
    public function test_guest_is_redirected_to_login(): void
    {
        $plan = ReadingPlan::factory()->create();

        $this->get('/reading-plans')->assertRedirect('/login');
        $this->get('/reading-plans/create')->assertRedirect('/login');
        $this->post('/reading-plans')->assertRedirect('/login');
        $this->get("/reading-plans/{$plan->id}/edit")->assertRedirect('/login');
        $this->put("/reading-plans/{$plan->id}")->assertRedirect('/login');
        $this->post("/reading-plans/{$plan->id}/complete")->assertRedirect('/login');
        $this->delete("/reading-plans/{$plan->id}")->assertRedirect('/login');

        $this->assertModelExists($plan);
    }

    // ---------------------------------------------------------------
    // 一覧
    // ---------------------------------------------------------------

    // 一覧には自分の計画だけが、期日の近い順に出る
    public function test_index_displays_only_own_plans_in_order_of_target_date(): void
    {
        $later = ReadingPlan::factory()->for($this->user)->create(['target_date' => '2026-01-20']);
        $sooner = ReadingPlan::factory()->for($this->user)->create(['target_date' => '2026-01-15']);
        ReadingPlan::factory()->create();

        $response = $this->actingAs($this->user)->get('/reading-plans');

        $response->assertOk();
        $this->assertSame([$sooner->id, $later->id], $response->viewData('readingPlans')->pluck('id')->all());
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function statusFilterProvider(): array
    {
        return [
            '進行中' => ['in_progress', ['in_progress']],
            '完了' => ['completed', ['completed']],
            '期限切れ' => ['expired', ['expired']],
            '空（すべて）' => ['', ['in_progress', 'completed', 'expired']],
            '知らない値（すべて）' => ['unknown', ['in_progress', 'completed', 'expired']],
        ];
    }

    // 状態で絞り込める
    #[DataProvider('statusFilterProvider')]
    public function test_index_can_be_filtered_by_status(string $status, array $expected): void
    {
        foreach (ReadingPlanStatus::cases() as $case) {
            ReadingPlan::factory()->for($this->user)->create(['status' => $case]);
        }

        $response = $this->actingAs($this->user)->get("/reading-plans?status={$status}");

        $response->assertOk();
        $this->assertSame($expected, $response->viewData('readingPlans')->pluck('status.value')->all());
    }

    // ---------------------------------------------------------------
    // 登録
    // ---------------------------------------------------------------

    // 作成画面に、書籍の選択肢が出る
    public function test_create_form_is_displayed_with_books(): void
    {
        Book::factory()->create(['title' => '選択肢の本']);

        $response = $this->actingAs($this->user)->get('/reading-plans/create');

        $response->assertOk();
        $response->assertSee('選択肢の本');
    }

    // 期日が今日でも登録でき、進行中になる
    public function test_user_can_create_plan_due_today(): void
    {
        $book = Book::factory()->create();

        $response = $this->actingAs($this->user)->post('/reading-plans', [
            'book_id' => $book->id,
            'target_date' => '2026-01-10',
        ]);

        $response->assertRedirect('/reading-plans');
        $response->assertSessionHas('success', '読書計画を登録しました。');
        $plan = ReadingPlan::sole();
        $this->assertSame($this->user->id, $plan->user_id);
        $this->assertSame($book->id, $plan->book_id);
        $this->assertSame('2026-01-10', $plan->target_date->toDateString());
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->status);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidStoreProvider(): array
    {
        return [
            '書籍が未選択' => [['book_id' => ''], 'book_id', '書籍を選択してください。'],
            '書籍が数字でない' => [['book_id' => 'abc'], 'book_id', '選択された書籍は存在しません。'],
            '書籍が存在しない' => [['book_id' => 9999], 'book_id', '選択された書籍は存在しません。'],
            '期日が空' => [['target_date' => ''], 'target_date', '期日は必須です。'],
            '期日が日付でない' => [['target_date' => 'abc'], 'target_date', '期日は有効な日付形式で入力してください。'],
            '期日が昨日' => [['target_date' => '2026-01-09'], 'target_date', '期日は今日以降の日付を指定してください。'],
        ];
    }

    // 入力に誤りがあると登録されず、エラーが出る
    #[DataProvider('invalidStoreProvider')]
    public function test_store_validation(array $input, string $field, string $message): void
    {
        $data = array_merge([
            'book_id' => Book::factory()->create()->id,
            'target_date' => '2026-01-10',
        ], $input);

        $response = $this->actingAs($this->user)->post('/reading-plans', $data);

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseCount('reading_plans', 0);
    }

    // 同じ書籍で進行中の計画があると、登録できない
    public function test_user_cannot_create_duplicate_in_progress_plan(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create();

        $response = $this->actingAs($this->user)->post('/reading-plans', [
            'book_id' => $plan->book_id,
            'target_date' => '2026-01-10',
        ]);

        $response->assertSessionHasErrors(['book_id' => 'この書籍は既に進行中の読書計画が存在します。']);
        $this->assertDatabaseCount('reading_plans', 1);
    }

    // 自分の完了・期限切れの計画や、他人の進行中の計画は、重複にならない
    public function test_finished_plans_and_others_plans_are_not_duplicates(): void
    {
        $book = Book::factory()->create();
        ReadingPlan::factory()->for($this->user)->for($book)->create(['status' => ReadingPlanStatus::Completed]);
        ReadingPlan::factory()->for($this->user)->for($book)->create(['status' => ReadingPlanStatus::Expired]);
        ReadingPlan::factory()->for($book)->create();

        $response = $this->actingAs($this->user)->post('/reading-plans', [
            'book_id' => $book->id,
            'target_date' => '2026-01-10',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reading_plans', 4);
    }

    // ---------------------------------------------------------------
    // 編集・更新（期限変更）
    // ---------------------------------------------------------------

    // 編集画面に、今の期日が入っている
    public function test_owner_can_view_edit_form(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create(['target_date' => '2026-01-15']);

        $response = $this->actingAs($this->user)->get("/reading-plans/{$plan->id}/edit");

        $response->assertOk();
        $response->assertSee('value="2026-01-15"', false);
    }

    // 進行中の計画の期日を変更できる（自分自身は重複にならない）
    public function test_owner_can_update_target_date(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create(['target_date' => '2026-01-15']);

        $response = $this->actingAs($this->user)->put("/reading-plans/{$plan->id}", ['target_date' => '2026-01-20']);

        $response->assertRedirect('/reading-plans');
        $response->assertSessionHas('success', '読書計画を更新しました。');
        $this->assertSame('2026-01-20', $plan->fresh()->target_date->toDateString());
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
    }

    // 期限切れの計画は、期日を今日以降にすると進行中に戻る
    public function test_expired_plan_returns_to_in_progress(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create([
            'target_date' => '2026-01-05',
            'status' => ReadingPlanStatus::Expired,
        ]);

        $this->actingAs($this->user)->put("/reading-plans/{$plan->id}", ['target_date' => '2026-01-10']);

        $this->assertSame('2026-01-10', $plan->fresh()->target_date->toDateString());
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
    }

    // 同じ書籍で別の計画が進行中なら、期限切れの計画は進行中に戻せない
    public function test_expired_plan_cannot_return_when_another_plan_is_in_progress(): void
    {
        $book = Book::factory()->create();
        ReadingPlan::factory()->for($this->user)->for($book)->create();
        $expired = ReadingPlan::factory()->for($this->user)->for($book)->create([
            'target_date' => '2026-01-05',
            'status' => ReadingPlanStatus::Expired,
        ]);

        $response = $this->actingAs($this->user)->put("/reading-plans/{$expired->id}", ['target_date' => '2026-01-10']);

        $response->assertSessionHasErrors(['target_date' => 'この書籍は既に進行中の読書計画が存在します。']);
        $this->assertSame(ReadingPlanStatus::Expired, $expired->fresh()->status);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidUpdateProvider(): array
    {
        return [
            '期日が空' => ['', '期日は必須です。'],
            '期日が日付でない' => ['abc', '期日は有効な日付形式で入力してください。'],
            '期日が昨日' => ['2026-01-09', '期日は今日以降の日付を指定してください。'],
        ];
    }

    // 期日に誤りがあると更新されず、エラーが出る
    #[DataProvider('invalidUpdateProvider')]
    public function test_update_validation(string $targetDate, string $message): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create(['target_date' => '2026-01-15']);

        $response = $this->actingAs($this->user)->put("/reading-plans/{$plan->id}", ['target_date' => $targetDate]);

        $response->assertSessionHasErrors(['target_date' => $message]);
        $this->assertSame('2026-01-15', $plan->fresh()->target_date->toDateString());
    }

    // 完了した計画は、本人でも編集・更新・読了ができない
    public function test_completed_plan_cannot_be_changed(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create(['status' => ReadingPlanStatus::Completed]);

        $this->actingAs($this->user);
        $this->get("/reading-plans/{$plan->id}/edit")->assertForbidden();
        // 入力に誤りがあっても、エラーではなく 403 になる
        $this->put("/reading-plans/{$plan->id}", ['target_date' => ''])->assertForbidden();
        $this->post("/reading-plans/{$plan->id}/complete")->assertForbidden();
    }

    // ---------------------------------------------------------------
    // 読了
    // ---------------------------------------------------------------

    /**
     * @return array<string, array{ReadingPlanStatus}>
     */
    public static function completableStatusProvider(): array
    {
        return [
            '進行中' => [ReadingPlanStatus::InProgress],
            '期限切れ' => [ReadingPlanStatus::Expired],
        ];
    }

    // 進行中・期限切れの計画を読了にすると、完了日時が入る
    #[DataProvider('completableStatusProvider')]
    public function test_owner_can_complete_plan(ReadingPlanStatus $status): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create(['status' => $status]);

        $response = $this->actingAs($this->user)->post("/reading-plans/{$plan->id}/complete");

        $response->assertRedirect('/reading-plans');
        $response->assertSessionHas('success', '読書計画を完了しました。');
        $this->assertSame(ReadingPlanStatus::Completed, $plan->fresh()->status);
        $this->assertSame('2026-01-10 12:00:00', $plan->fresh()->completed_at->toDateTimeString());
    }

    // ---------------------------------------------------------------
    // 削除
    // ---------------------------------------------------------------

    // 計画を削除すると、その計画の通知だけが一緒に消える
    public function test_owner_can_delete_plan_with_its_notifications(): void
    {
        $plan = ReadingPlan::factory()->for($this->user)->create();
        $otherPlan = ReadingPlan::factory()->for($this->user)->create();
        $this->createNotification($plan);
        $remaining = $this->createNotification($otherPlan);

        $response = $this->actingAs($this->user)->delete("/reading-plans/{$plan->id}");

        $response->assertRedirect('/reading-plans');
        $response->assertSessionHas('success', '読書計画を削除しました。');
        $this->assertModelMissing($plan);
        $this->assertModelExists($otherPlan);
        $this->assertSame([$remaining], $this->user->notifications()->pluck('id')->all());
    }

    // ---------------------------------------------------------------
    // 他人の計画
    // ---------------------------------------------------------------

    // 他人の計画は、編集・更新・読了・削除のどれも 403 で、計画は変わらない
    public function test_user_cannot_operate_others_plan(): void
    {
        $plan = ReadingPlan::factory()->create(['target_date' => '2026-01-15']);

        $this->actingAs($this->user);
        $this->get("/reading-plans/{$plan->id}/edit")->assertForbidden();
        $this->put("/reading-plans/{$plan->id}", ['target_date' => '2026-01-20'])->assertForbidden();
        $this->post("/reading-plans/{$plan->id}/complete")->assertForbidden();
        $this->delete("/reading-plans/{$plan->id}")->assertForbidden();

        $this->assertSame('2026-01-15', $plan->fresh()->target_date->toDateString());
        $this->assertSame(ReadingPlanStatus::InProgress, $plan->fresh()->status);
    }

    /**
     * 計画のリマインダー通知を作り、その ID を返す。
     */
    private function createNotification(ReadingPlan $plan): string
    {
        $id = (string) Str::uuid();

        $plan->user->notifications()->create([
            'id' => $id,
            'type' => 'reminder',
            'data' => ['plan_id' => $plan->id],
        ]);

        return $id;
    }
}
