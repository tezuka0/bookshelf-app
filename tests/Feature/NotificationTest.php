<?php

namespace Tests\Feature;

use App\Enums\ReminderTiming;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\PlanReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 指定したユーザーの読書計画を作り、その計画のリマインダー通知を1件送って返す
     */
    private function notifyUser(User $user, ReminderTiming $timing, string $bookTitle = 'テスト本'): DatabaseNotification
    {
        $plan = ReadingPlan::factory()->for($user)->create();
        $plan->book->update(['title' => $bookTitle]);

        $user->notify(new PlanReminderNotification($plan, $timing));

        return $user->notifications()->latest()->first();
    }

    // ---------------------------------------------------------------
    // ゲスト
    // ---------------------------------------------------------------

    // ゲストは通知一覧を開けず /login に移動する
    public function test_guest_cannot_view_notifications(): void
    {
        $response = $this->get('/notifications');

        $response->assertRedirect('/login');
    }

    // ゲストは既読にできず /login に移動し、未読のまま
    public function test_guest_cannot_mark_notification_as_read(): void
    {
        $notification = $this->notifyUser(User::factory()->create(), ReminderTiming::OnDueDate);

        $response = $this->post("/notifications/{$notification->id}/read");

        $response->assertRedirect('/login');
        $this->assertNull($notification->fresh()->read_at);
    }

    // ---------------------------------------------------------------
    // 一覧
    // ---------------------------------------------------------------

    // 一覧には自分の通知のタイトルと本文が出て、他人の通知は出ない
    public function test_index_displays_own_notifications_only(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, ReminderTiming::ThreeDaysBefore, '自分の本');
        $this->notifyUser(User::factory()->create(), ReminderTiming::OnDueDate, '他人の本');

        $response = $this->actingAs($user)->get('/notifications');

        $response->assertOk();
        $response->assertSee('期日の3日前です');
        $response->assertSee('「自分の本」の期日まであと3日です。');
        $response->assertDontSee('他人の本');
    }

    // 一覧は新しい通知が上に並ぶ
    public function test_index_displays_notifications_newest_first(): void
    {
        $user = User::factory()->create();
        $this->travelTo(now()->subDays(2));
        $this->notifyUser($user, ReminderTiming::ThreeDaysBefore, '古い通知の本');
        $this->travelBack();
        $this->notifyUser($user, ReminderTiming::OnDueDate, '新しい通知の本');

        $response = $this->actingAs($user)->get('/notifications');

        $response->assertSeeInOrder(['新しい通知の本', '古い通知の本']);
    }

    // 通知がないときは「通知はありません。」と出る
    public function test_index_displays_message_when_no_notifications(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/notifications');

        $response->assertOk();
        $response->assertSee('通知はありません。');
    }

    // ---------------------------------------------------------------
    // 既読
    // ---------------------------------------------------------------

    // 自分の通知を既読にすると read_at が入り、一覧へ移動する
    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = $this->notifyUser($user, ReminderTiming::OnDueDate);

        $response = $this->actingAs($user)->post("/notifications/{$notification->id}/read");

        $response->assertRedirect('/notifications');
        $response->assertSessionHas('success', '通知を既読にしました。');
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertCount(0, $user->fresh()->unreadNotifications);
    }

    // 既読にした通知には「未読」の印と「既読にする」ボタンが出ない
    public function test_read_notification_is_not_marked_as_unread(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, ReminderTiming::OnDueDate)->markAsRead();

        $response = $this->actingAs($user)->get('/notifications');

        $response->assertOk();
        $response->assertSee('今日が期日です');
        $response->assertDontSee('既読にする');
    }

    // 1件を既読にしても、ほかの通知は未読のまま
    public function test_other_notifications_stay_unread(): void
    {
        $user = User::factory()->create();
        $notification = $this->notifyUser($user, ReminderTiming::ThreeDaysBefore, '既読にする本');
        $this->travel(1)->days();
        $unread = $this->notifyUser($user, ReminderTiming::OnDueDate, '未読のままの本');

        $this->actingAs($user)->post("/notifications/{$notification->id}/read");

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($unread->fresh()->read_at);
    }

    // 他人の通知は既読にできず 404、未読のまま
    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $notification = $this->notifyUser(User::factory()->create(), ReminderTiming::OnDueDate);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post("/notifications/{$notification->id}/read");

        $response->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }
}
