<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Device;
use App\Models\User;
use App\Notifications\DeviceReplacementReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_the_users_notifications(): void
    {
        $user = $this->notifiedUser();
        $this->notifiedUser();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewIs('notifications.index')
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->sole()->is($user->notifications()->sole()));
    }

    public function test_update_marks_one_notification_as_read(): void
    {
        $user = $this->notifiedUser(2);
        $notification = $user->notifications()->first();

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->patch(route('notifications.update', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->refresh()->read_at);
        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_mark_all_as_read_leaves_other_users_notifications_unread(): void
    {
        $user = $this->notifiedUser(2);
        $other = $this->notifiedUser();

        $this->actingAs($user)
            ->patch(route('notifications.read-all'))
            ->assertSessionHas('success', 'All notifications were marked as read.');

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = $this->notifiedUser();

        $this->actingAs(User::factory()->create())
            ->patch(route('notifications.update', $owner->notifications()->sole()->id))
            ->assertNotFound();

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    private function notifiedUser(int $count = 1): User
    {
        $user = User::factory()->create();

        Device::factory()->count($count)->create()
            ->each(fn (Device $device) => $user->notify(new DeviceReplacementReminder($device)));

        return $user;
    }
}
