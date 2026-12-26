<?php

namespace Tests\Feature;

use App\Enums\FaultStatus;
use App\Enums\MaintenanceType;
use App\Models\Comment;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\CommentAdded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Two supervisors, A and B, each with a lab, its records and a technician.
 */
class DataScopingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, array{supervisor: User, technician: User, lab: Lab, device: Device, fault: Fault, maintenance: Maintenance, calibration: Maintenance}>
     */
    private array $sides;

    private User $admin;

    private User $unassigned;

    private FaultType $faultType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->unassigned = User::factory()->technician()->create();
        $this->faultType = FaultType::factory()->create();

        foreach (['A' => 100, 'B' => 900] as $name => $cost) {
            $supervisor = User::factory()->supervisor()->create();
            $lab = Lab::factory()->for($supervisor, 'supervisor')->create(['name' => "Lab {$name}"]);
            $technician = User::factory()->assignedToLabs($lab)->create(['name' => "Technician {$name}"]);
            $device = Device::factory()->for($lab)->create(['name' => "Device-{$name}", 'purchase_date' => today()->subYears(6), 'expected_lifetime_years' => 5]);
            $fault = Fault::factory()->for($device)->for($this->faultType)->create();
            $maintenance = Maintenance::factory()->for($device)->create(['title' => "Cleaning {$name}", 'technician_id' => $technician->id]);
            $calibration = Maintenance::factory()->for($device)->calibration()->completed()->create(['title' => "Calibration {$name}", 'cost' => $cost, 'result' => 'passed', 'technician_id' => $technician->id]);

            $this->sides[$name] = compact('supervisor', 'technician', 'lab', 'device', 'fault', 'maintenance', 'calibration');
        }
    }

    #[TestWith(['supervisor'])]
    #[TestWith(['technician'])]
    public function test_lists_show_only_the_users_side(string $role): void
    {
        ['lab' => $lab, 'device' => $device, 'fault' => $fault, 'maintenance' => $maintenance] = $this->sides['A'];
        $this->actingAs($this->sides['A'][$role]);
        Model::preventLazyLoading();

        $this->get(route('labs.index'))->assertViewHas('labs', fn ($labs): bool => $labs->sole()->is($lab))->assertDontSee('Lab B');
        $this->get(route('devices.index'))
            ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device))
            ->assertViewHas('labs', fn ($labs): bool => $labs->sole()->is($lab))
            ->assertDontSee('Device-B');
        $this->get(route('devices.index', ['lab_id' => $this->sides['B']['lab']->id]))->assertViewHas('devices', fn ($devices): bool => $devices->isEmpty());
        $this->get(route('lifecycle.index'))->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device));
        $this->get(route('faults.index'))
            ->assertViewHas('faults', fn ($faults): bool => $faults->sole()->is($fault))
            ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device))
            ->assertViewHas('technicians', fn ($technicians): bool => $technicians->pluck('name')->all() === ['Technician A'])
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 1)
            ->assertDontSee('Device-B');
        $this->get(route('maintenances.index'))
            ->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->total() === 2)
            ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 2 && $stats['completed'] === 1)
            ->assertDontSee('Cleaning B');
        $this->get(route('maintenances.index', ['type' => MaintenanceType::Calibration->value]))
            ->assertViewHas('calibrationStats', fn (array $stats): bool => $stats['required'] === 1)
            ->assertDontSee('Device-B');
        $this->get(route('maintenances.index', ['type' => 'preventive', 'status' => 'scheduled']))
            ->assertViewHas('schedule', fn ($schedule): bool => $schedule->flatten()->sole()->is($maintenance));
        $this->get(route('fault-types.index'))->assertViewHas('faultTypes', fn ($types): bool => $types->sole()->faults_count === 1);
        $this->get(route('dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => [$stats['labs'], $stats['devices'], $stats['open_faults'], $stats['upcoming_maintenances'], $stats['devices_nearing_end_of_life']] === [1, 1, 1, 1, 1])
            ->assertViewHas('recentDevices', fn ($devices): bool => $devices->sole()->is($device))
            ->assertViewHas('recentFaults', fn ($faults): bool => $faults->sole()->is($fault))
            ->assertViewHas('upcomingMaintenances', fn ($maintenances): bool => $maintenances->sole()->is($maintenance))
            ->assertViewHas('devicesNearingEndOfLife', fn ($devices): bool => $devices->sole()->is($device))
            ->assertDontSee('Device-B');
        $this->get(route('devices.show', $device))->assertOk();
        $this->get(route('faults.show', $fault))->assertOk();
    }

    public function test_reports_cover_only_the_supervisors_labs(): void
    {
        $this->actingAs($this->sides['A']['supervisor'])
            ->get(route('reports.index'))
            ->assertViewHas('devicesByStatus', fn (array $counts): bool => array_sum($counts) === 1)
            ->assertViewHas('faultsBySeverity', fn (array $counts): bool => array_sum($counts) === 1)
            ->assertViewHas('faultsByType', fn ($counts): bool => $counts->sum() === 1)
            ->assertViewHas('mostFaultyDevices', fn ($devices): bool => $devices->sole()->is($this->sides['A']['device']))
            ->assertViewHas('maintenanceCostTotal', 100.0)
            ->assertViewHas('completedCalibrations', 1)
            ->assertViewHas('calibrationsByResult', fn (array $counts): bool => $counts['passed'] === 1)
            ->assertViewHas('devicesNearingEndOfLife', fn ($devices): bool => $devices->sole()->is($this->sides['A']['device']))
            ->assertDontSee('Device-B');
    }

    public function test_admin_sees_both_sides(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('devices.index'))->assertViewHas('devices', fn ($devices): bool => $devices->total() === 2);
        $this->get(route('faults.index'))->assertViewHas('faults', fn ($faults): bool => $faults->total() === 2);
        $this->get(route('maintenances.index'))->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->total() === 4);
        $this->get(route('reports.index'))->assertViewHas('maintenanceCostTotal', 1000.0);
        $this->get(route('dashboard'))->assertViewHas('stats', fn (array $stats): bool => $stats['labs'] === 2 && $stats['devices'] === 2);
    }

    #[TestWith(['supervisor'])]
    #[TestWith(['technician'])]
    #[TestWith(['unassigned'])]
    public function test_records_of_another_side_are_forbidden_by_url(string $role): void
    {
        ['lab' => $lab, 'device' => $device, 'fault' => $fault, 'maintenance' => $maintenance] = $this->sides['B'];
        $user = $role === 'unassigned' ? $this->unassigned : $this->sides['A'][$role];
        $comment = $fault->comments()->create(['user_id' => $user->id, 'body' => 'Old note']);
        $this->actingAs($user);

        foreach ([
            route('labs.show', $lab),
            route('devices.show', $device),
            route('devices.edit', $device),
            route('faults.show', $fault),
            route('faults.edit', $fault),
            route('maintenances.show', $maintenance),
            route('maintenances.edit', $maintenance),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->put(route('devices.update', $device), [])->assertForbidden();
        $this->put(route('faults.update', $fault), [])->assertForbidden();
        $this->patch(route('faults.status.update', $fault), ['status' => FaultStatus::InProgress->value])->assertForbidden();
        $this->patch(route('faults.assignment.update', $fault), ['assigned_to' => $user->id])->assertForbidden();
        $this->post(route('faults.comments.store', $fault), ['body' => 'Hi'])->assertForbidden();
        $this->put(route('maintenances.update', $maintenance), [])->assertForbidden();
        $this->patch(route('maintenances.start', $maintenance))->assertForbidden();
        $this->post(route('maintenances.completion.store', $maintenance))->assertForbidden();
        $this->post(route('maintenances.comments.store', $maintenance), ['body' => 'Hi'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertSame(1, Comment::count());
        $this->assertSame(FaultStatus::Pending, $fault->refresh()->status);
    }

    public function test_supervisor_cannot_submit_ids_of_another_side(): void
    {
        $this->actingAs($this->sides['A']['supervisor']);

        $this->post(route('devices.store'), ['lab_id' => $this->sides['B']['lab']->id])->assertSessionHasErrors('lab_id');
        $this->put(route('devices.update', $this->sides['A']['device']), ['lab_id' => $this->sides['B']['lab']->id])->assertSessionHasErrors('lab_id');
        $this->post(route('faults.store'), ['device_id' => $this->sides['B']['device']->id])->assertSessionHasErrors('device_id');
    }

    public function test_technician_cannot_submit_ids_of_another_side(): void
    {
        $other = $this->sides['B'];
        $this->actingAs($this->sides['A']['technician']);

        $this->post(route('faults.store'), ['device_id' => $other['device']->id])->assertSessionHasErrors('device_id');
        $this->post(route('maintenances.store'), ['device_id' => $other['device']->id, 'technician_id' => $other['technician']->id])
            ->assertSessionHasErrors('device_id')
            ->assertSessionDoesntHaveErrors('technician_id');
        $this->post(route('maintenances.store'), ['device_ids' => [$this->sides['A']['device']->id, $other['device']->id], 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15'])
            ->assertSessionHasErrors('device_ids.1');
        $this->put(route('maintenances.update', $this->sides['A']['maintenance']), ['device_id' => $other['device']->id])->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('maintenances', 4);
    }

    public function test_dropdowns_offer_only_what_is_in_scope(): void
    {
        $side = $this->sides['A'];
        $onlyOwnDevice = fn ($devices): bool => $devices->sole()->is($side['device']);
        $this->actingAs($side['technician']);

        $this->get(route('faults.create', ['device_id' => $this->sides['B']['device']->id]))
            ->assertViewHas('devices', $onlyOwnDevice)
            ->assertViewHas('selectedDeviceId', null);
        $this->get(route('maintenances.create', ['device_id' => $side['device']->id]))
            ->assertViewHas('devices', $onlyOwnDevice)
            ->assertViewHas('selectedDeviceId', $side['device']->id)
            ->assertViewHas('technicians', fn ($technicians): bool => $technicians->pluck('name')->all() === ['Technician A']);

        $this->actingAs($side['supervisor'])
            ->get(route('devices.create'))
            ->assertViewHas('labs', fn ($labs): bool => $labs->sole()->is($side['lab']));
    }

    public function test_unassigned_technician_sees_and_works_only_on_what_is_assigned_to_them(): void
    {
        ['device' => $device, 'fault' => $fault, 'maintenance' => $maintenance] = $this->sides['B'];
        $fault->update(['assigned_to' => $this->unassigned->id]);
        $maintenance->update(['technician_id' => $this->unassigned->id]);
        $this->actingAs($this->unassigned);
        Model::preventLazyLoading();

        $this->get(route('labs.index'))->assertViewHas('labs', fn ($labs): bool => $labs->isEmpty());
        $this->get(route('devices.index'))->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device));
        $this->get(route('faults.index'))->assertViewHas('faults', fn ($faults): bool => $faults->sole()->is($fault));
        $this->get(route('maintenances.index'))->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($maintenance));
        $this->get(route('dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => [$stats['devices'], $stats['open_faults']] === [1, 1])
            ->assertViewHas('assignedFaults', fn ($faults): bool => $faults->sole()->is($fault))
            ->assertSee('You are not linked to a supervisor yet');
        $this->get(route('faults.show', $fault))->assertOk()->assertSee(route('devices.show', $device), false);
        $this->get(route('maintenances.edit', $maintenance))->assertOk()->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($device));
        $this->get(route('devices.show', $device))->assertOk()->assertDontSee(route('labs.show', $device->lab), false);

        $this->put(route('maintenances.update', $maintenance), ['device_id' => $device->id, 'title' => 'Renamed', 'scheduled_date' => '2027-01-15'])->assertSessionHasNoErrors();
        $this->patch(route('faults.status.update', $fault), ['status' => FaultStatus::InProgress->value])->assertSessionHasNoErrors();
        $this->post(route('maintenances.completion.store', $maintenance))->assertSessionHasNoErrors();

        $this->assertSame(FaultStatus::InProgress, $fault->refresh()->status);
    }

    public function test_comment_notifications_skip_people_who_can_no_longer_see_the_record(): void
    {
        Notification::fake();
        $fault = $this->sides['A']['fault'];
        $reporter = $this->sides['B']['supervisor'];
        $fault->update(['reported_by' => $reporter->id]);

        $this->actingAs($this->sides['A']['technician'])
            ->post(route('faults.comments.store', $fault), ['body' => 'Fixed'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($this->admin, CommentAdded::class);
        Notification::assertNotSentTo($reporter, CommentAdded::class);
    }
}
