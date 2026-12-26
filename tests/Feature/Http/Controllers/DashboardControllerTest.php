<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarises_devices_faults_and_maintenances(): void
    {
        $lab = Lab::factory()->create();
        $working = Device::factory()->for($lab)->create();
        $faulty = Device::factory()->for($lab)->withStatus(DeviceStatus::Faulty)->create();
        Fault::factory()->for($faulty)->create();
        Fault::factory()->for($working)->resolved()->create();
        Maintenance::factory()->for($working)->overdue()->create();
        Maintenance::factory()->for($working)->create();
        Maintenance::factory()->for($working)->create(['scheduled_date' => today()->addDays(30)]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('stats', [
                'labs' => 1,
                'devices' => 2,
                'devices_by_status' => ['working' => 1, 'faulty' => 1, 'under_maintenance' => 0, 'out_of_service' => 0],
                'open_faults' => 1,
                'overdue_maintenances' => 1,
                'upcoming_maintenances' => 1,
                'upcoming_calibrations' => 0,
                'devices_nearing_end_of_life' => 0,
            ]);
    }

    public function test_dashboard_counts_upcoming_calibrations_and_devices_nearing_end_of_life(): void
    {
        $device = Device::factory()->create(['purchase_date' => today()->subYears(5), 'expected_lifetime_years' => 5]);
        Maintenance::factory()->for($device)->calibration()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['upcoming_calibrations'] === 1 && $stats['devices_nearing_end_of_life'] === 1)
            ->assertViewHas('devicesNearingEndOfLife', fn ($devices): bool => $devices->sole()->is($device))
            ->assertViewHas('unreadNotificationsCount', 0);
    }

    public function test_dashboard_lists_the_open_faults_assigned_to_the_technician(): void
    {
        $technician = User::factory()->technician()->create();
        $mine = Fault::factory()->inProgress()->assignedTo($technician)->create();
        Fault::factory()->resolved()->assignedTo($technician)->create();
        Fault::factory()->assignedTo(User::factory()->technician()->create())->create();

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertViewHas('assignedFaults', fn ($faults): bool => $faults->sole()->is($mine));
    }

    public function test_dashboard_lists_the_five_most_recently_added_devices(): void
    {
        $devices = Device::factory()->count(6)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertViewHas('recentDevices', fn ($recent): bool => $recent->pluck('id')->all() === $devices->pluck('id')->reverse()->take(5)->values()->all());
    }
}
