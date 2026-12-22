<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_can_be_limited_to_overdue_maintenances(): void
    {
        $overdue = Maintenance::factory()->overdue()->create();
        Maintenance::factory()->create();
        Maintenance::factory()->overdue()->completed()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('maintenances.index', ['overdue' => 1]))
            ->assertOk()
            ->assertViewIs('maintenances.index')
            ->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($overdue));
    }

    public function test_technician_schedules_a_periodic_maintenance(): void
    {
        $technician = User::factory()->technician()->create();
        $device = Device::factory()->create();

        $this->actingAs($technician)
            ->post(route('maintenances.store'), [
                'device_id' => $device->id,
                'technician_id' => $technician->id,
                'title' => 'Dust cleaning',
                'scheduled_date' => '2027-01-15',
                'interval_days' => 90,
            ])
            ->assertRedirect(route('maintenances.show', Maintenance::sole()))
            ->assertSessionHas('success', 'The maintenance was scheduled.');

        $maintenance = Maintenance::sole();

        $this->assertSame($device->id, $maintenance->device_id);
        $this->assertSame($technician->id, $maintenance->technician_id);
        $this->assertSame('2027-01-15', $maintenance->scheduled_date->toDateString());
        $this->assertSame(90, $maintenance->interval_days);
        $this->assertSame(MaintenanceStatus::Scheduled, $maintenance->status);
    }

    public function test_admin_schedules_a_calibration_and_can_filter_the_list_by_type(): void
    {
        $admin = User::factory()->admin()->create();
        Maintenance::factory()->create();

        $this->actingAs($admin)
            ->post(route('maintenances.store'), [
                'device_id' => Device::factory()->create()->id,
                'type' => MaintenanceType::Calibration->value,
                'title' => 'Sensor calibration',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('maintenances.index', ['type' => MaintenanceType::Calibration->value]))
            ->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->title === 'Sensor calibration');
    }

    public function test_store_rejects_an_unknown_type(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), ['type' => 'inspection'])
            ->assertSessionHasErrors('type');
    }

    public function test_supervisor_is_forbidden_from_scheduling_maintenances(): void
    {
        $this->actingAs(User::factory()->supervisor()->create())
            ->post(route('maintenances.store'), [
                'device_id' => Device::factory()->create()->id,
                'title' => 'Dust cleaning',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertForbidden();
    }

    public function test_store_requires_device_title_and_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), [])
            ->assertSessionHasErrors(['device_id', 'title', 'scheduled_date']);
    }

    public function test_store_rejects_a_technician_who_does_not_have_the_technician_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), [
                'device_id' => Device::factory()->create()->id,
                'technician_id' => User::factory()->supervisor()->create()->id,
                'title' => 'Dust cleaning',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertSessionHasErrors(['technician_id' => 'The selected technician id is invalid.']);
    }

    public function test_update_can_cancel_a_maintenance(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('maintenances.update', $maintenance), $this->payload($maintenance, MaintenanceStatus::Cancelled))
            ->assertRedirect(route('maintenances.show', $maintenance));

        $this->assertSame(MaintenanceStatus::Cancelled, $maintenance->refresh()->status);
    }

    public function test_update_cannot_mark_a_maintenance_completed(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('maintenances.update', $maintenance), $this->payload($maintenance, MaintenanceStatus::Completed))
            ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);

        $this->assertSame(MaintenanceStatus::Scheduled, $maintenance->refresh()->status);
    }

    public function test_technician_is_forbidden_from_deleting_maintenances(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->technician()->create())
            ->delete(route('maintenances.destroy', $maintenance))
            ->assertForbidden();

        $this->assertModelExists($maintenance);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Maintenance $maintenance, MaintenanceStatus $status): array
    {
        return [
            'device_id' => $maintenance->device_id,
            'title' => $maintenance->title,
            'scheduled_date' => $maintenance->scheduled_date->toDateString(),
            'status' => $status->value,
        ];
    }
}
