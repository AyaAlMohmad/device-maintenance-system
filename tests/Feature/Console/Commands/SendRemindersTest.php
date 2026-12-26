<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Device;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\DeviceReplacementReminder;
use App\Notifications\MaintenanceReminder;
use App\Notifications\NotificationMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $technician;

    private Lab $lab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-03-01 08:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->supervisor = User::factory()->supervisor()->create();
        $this->technician = User::factory()->technician()->create();
        $this->lab = Lab::factory()->for($this->supervisor, 'supervisor')->create();
    }

    public function test_overdue_and_upcoming_maintenance_notify_admins_technician_and_supervisor(): void
    {
        $device = Device::factory()->for($this->lab)->create(['name' => 'PC-07', 'purchase_date' => null]);
        $overdue = Maintenance::factory()->for($device)->overdue()->create(['technician_id' => $this->technician->id]);
        $upcoming = Maintenance::factory()->for($device)->calibration()->create(['technician_id' => $this->technician->id]);

        $this->artisan('app:send-reminders')->expectsOutput('Sent 6 reminders.')->assertSuccessful();

        foreach ([$this->admin, $this->supervisor, $this->technician] as $user) {
            $reminders = $user->notifications()->where('type', MaintenanceReminder::class)->get();

            $this->assertEqualsCanonicalizing([$overdue->id, $upcoming->id], $reminders->pluck('data.maintenance_id')->all());
            $messages = $reminders->map(fn ($reminder): string => NotificationMessage::render($reminder->data));

            $this->assertContains('Calibration for PC-07 is due on 2027-03-04.', $messages);
            $this->assertContains('Preventive maintenance for PC-07 is overdue. It was due on 2027-02-26.', $messages);
        }
    }

    public function test_device_nearing_end_of_life_notifies_admins_and_supervisor(): void
    {
        $device = Device::factory()->for($this->lab)->create(['purchase_date' => '2022-04-01', 'expected_lifetime_years' => 5]);

        $this->artisan('app:send-reminders')->assertSuccessful();

        $this->assertSame($device->id, $this->admin->notifications()->sole()->data['device_id']);
        $this->assertSame(DeviceReplacementReminder::class, $this->supervisor->notifications()->sole()->type);
        $this->assertSame(0, $this->technician->notifications()->count());
    }

    public function test_reminders_are_repeated_only_after_seven_days(): void
    {
        $device = Device::factory()->for($this->lab)->create(['purchase_date' => '2022-04-01', 'expected_lifetime_years' => 5]);
        Maintenance::factory()->for($device)->overdue()->create(['technician_id' => $this->technician->id]);
        $this->artisan('app:send-reminders')->expectsOutput('Sent 5 reminders.')->assertSuccessful();

        $this->travel(6)->days();
        $this->artisan('app:send-reminders')->expectsOutput('Sent 0 reminders.')->assertSuccessful();

        $this->travel(2)->days();
        $this->artisan('app:send-reminders')->expectsOutput('Sent 5 reminders.')->assertSuccessful();
    }

    public function test_far_future_and_closed_items_are_not_notified(): void
    {
        $device = Device::factory()->for($this->lab)->create(['purchase_date' => '2026-01-01', 'expected_lifetime_years' => 5]);
        Maintenance::factory()->for($device)->create(['scheduled_date' => today()->addDays(30)]);
        Maintenance::factory()->for($device)->overdue()->completed()->create();

        $this->artisan('app:send-reminders')->expectsOutput('Sent 0 reminders.')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_command_is_scheduled_daily(): void
    {
        $this->app->make(Kernel::class)->bootstrap();

        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(fn ($event): bool => str_contains((string) $event->command, 'app:send-reminders'));

        $this->assertSame('0 7 * * *', $event->expression);
    }

    public function test_unfinished_work_in_progress_is_still_reminded(): void
    {
        $device = Device::factory()->for($this->lab)->create(['purchase_date' => null]);
        Maintenance::factory()->for($device)->inProgress()->overdue()->create();

        $this->artisan('app:send-reminders')->expectsOutput('Sent 2 reminders.')->assertSuccessful();
    }
}
