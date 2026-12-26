<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\CalibrationValidity;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Lab;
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

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('maintenances.index', ['overdue' => 1]))
            ->assertOk()
            ->assertViewIs('maintenances.index')
            ->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($overdue));
    }

    public function test_technician_schedules_a_periodic_maintenance(): void
    {
        $device = Device::factory()->create();
        $technician = $this->technicianIn($device->lab);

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

    public function test_supervisor_cannot_schedule_maintenance_for_another_labs_device(): void
    {
        $this->actingAs(User::factory()->supervisor()->create())
            ->post(route('maintenances.store'), [
                'device_id' => Device::factory()->create()->id,
                'title' => 'Dust cleaning',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('maintenances', 0);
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

        $this->actingAs($this->technicianIn($maintenance->device->lab))
            ->delete(route('maintenances.destroy', $maintenance))
            ->assertForbidden();

        $this->assertModelExists($maintenance);
    }

    public function test_one_maintenance_is_scheduled_for_each_selected_device(): void
    {
        $devices = Device::factory()->count(3)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), [
                'device_ids' => $devices->pluck('id')->all(),
                'title' => 'Dust cleaning',
                'category' => MaintenanceCategory::Cleaning->value,
                'scheduled_date' => '2027-01-15',
            ])
            ->assertRedirect(route('maintenances.index'))
            ->assertSessionHas('success', 'Maintenance was scheduled for 3 devices.');

        $this->assertEqualsCanonicalizing($devices->pluck('id')->all(), Maintenance::pluck('device_id')->all());
        $this->assertSame(3, Maintenance::where('category', MaintenanceCategory::Cleaning)->count());
    }

    public function test_an_unknown_device_in_the_selection_schedules_nothing(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), [
                'device_ids' => [Device::factory()->create()->id, 999],
                'title' => 'Dust cleaning',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertSessionHasErrors('device_ids.1');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_details_that_do_not_apply_to_the_type_are_dropped(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.store'), [
                'device_id' => Device::factory()->create()->id,
                'type' => MaintenanceType::Corrective->value,
                'title' => 'Replace the power supply',
                'category' => MaintenanceCategory::Cleaning->value,
                'performed_by' => 'National lab',
                'scheduled_date' => '2027-01-15',
            ])
            ->assertSessionHasNoErrors();

        $maintenance = Maintenance::sole();

        $this->assertSame(MaintenanceType::Corrective, $maintenance->type);
        $this->assertNull($maintenance->category);
        $this->assertNull($maintenance->performed_by);
    }

    public function test_editing_work_in_progress_keeps_it_in_progress(): void
    {
        $maintenance = Maintenance::factory()->inProgress()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('maintenances.update', $maintenance), $this->payload($maintenance, MaintenanceStatus::Scheduled))
            ->assertSessionHasErrors('status');

        $this->put(route('maintenances.update', $maintenance), $this->payload($maintenance, MaintenanceStatus::InProgress))
            ->assertSessionHasNoErrors();

        $this->assertSame(MaintenanceStatus::InProgress, $maintenance->refresh()->status);
    }

    public function test_update_cannot_start_a_maintenance(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('maintenances.update', $maintenance), $this->payload($maintenance, MaintenanceStatus::InProgress))
            ->assertSessionHasErrors('status');
    }

    public function test_index_counts_maintenances(): void
    {
        $this->travelTo('2027-03-15');
        Maintenance::factory()->create(['scheduled_date' => '2027-03-01']);
        Maintenance::factory()->inProgress()->create(['scheduled_date' => '2027-03-31']);
        Maintenance::factory()->completed()->create(['scheduled_date' => '2027-02-28']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('maintenances.index'))
            ->assertViewHas('stats', ['total' => 3, 'this_month' => 2, 'in_progress' => 1, 'completed' => 1])
            ->assertViewHas('calibrationStats', null)
            ->assertViewHas('schedule', null);
    }

    public function test_calibration_list_reports_the_validity_of_each_device(): void
    {
        $this->travelTo('2027-03-01');
        [$valid, $dueSoon, $overdue] = Device::factory()->count(3)->sequence(['name' => 'A'], ['name' => 'B'], ['name' => 'C'])->create();
        Maintenance::factory()->for($valid)->calibration()->completed()->create(['performed_by' => 'National lab']);
        Maintenance::factory()->for($valid)->calibration()->create(['scheduled_date' => '2027-06-01']);
        Maintenance::factory()->for($dueSoon)->calibration()->create(['scheduled_date' => '2027-03-31']);
        Maintenance::factory()->for($overdue)->calibration()->inProgress()->create(['scheduled_date' => '2027-02-28']);
        Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('maintenances.index', ['type' => MaintenanceType::Calibration->value]))
            ->assertViewHas('calibrationStats', ['required' => 3, 'valid' => 1, 'due_soon' => 1, 'overdue' => 1])
            ->assertViewHas('calibrationRows', fn ($rows): bool => $rows->pluck('validity')->all() === [CalibrationValidity::Valid, CalibrationValidity::DueSoon, CalibrationValidity::Overdue]
                && $rows->first()['next']->scheduled_date->toDateString() === '2027-06-01')
            ->assertSee('National lab');
    }

    public function test_scheduled_preventive_maintenance_is_grouped_into_a_timetable(): void
    {
        $lab = Lab::factory()->create(['name' => 'Software lab']);
        Device::factory()->count(2)->for($lab)->create()->each(
            fn (Device $device) => Maintenance::factory()->for($device)->create(['title' => 'Dust cleaning', 'scheduled_date' => '2027-01-15'])
        );
        Maintenance::factory()->create(['scheduled_date' => '2027-02-01']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('maintenances.index', ['type' => 'preventive', 'status' => 'scheduled']))
            ->assertViewHas('schedule', fn ($schedule): bool => $schedule->map->count()->all() === [2, 1])
            ->assertSee('Software lab · Devices: 2');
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
