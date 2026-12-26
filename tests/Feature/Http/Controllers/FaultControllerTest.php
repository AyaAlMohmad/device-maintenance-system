<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filters_faults_by_status(): void
    {
        $inProgress = Fault::factory()->inProgress()->create();
        Fault::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('faults.index', ['status' => FaultStatus::InProgress->value]))
            ->assertOk()
            ->assertViewIs('faults.index')
            ->assertViewHas('faults', fn ($faults): bool => $faults->sole()->is($inProgress));
    }

    public function test_reporting_a_fault_records_the_reporter_and_marks_the_device_faulty(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $device = Device::factory()->for(Lab::factory()->for($supervisor, 'supervisor'))->create();
        $faultType = FaultType::factory()->create();

        $this->actingAs($supervisor)
            ->post(route('faults.store'), [
                'device_id' => $device->id,
                'fault_type_id' => $faultType->id,
                'description' => 'The screen stays black.',
                'severity' => FaultSeverity::High->value,
            ])
            ->assertRedirect(route('faults.show', Fault::sole()))
            ->assertSessionHas('success', 'The fault was reported.');

        $this->assertDatabaseHas('faults', [
            'device_id' => $device->id,
            'fault_type_id' => $faultType->id,
            'reported_by' => $supervisor->id,
            'assigned_to' => null,
            'severity' => FaultSeverity::High->value,
            'status' => FaultStatus::Pending->value,
        ]);
        $this->assertSame(DeviceStatus::Faulty, $device->refresh()->status);
    }

    public function test_reporting_a_fault_keeps_a_device_that_is_already_under_maintenance(): void
    {
        $device = Device::factory()->withStatus(DeviceStatus::UnderMaintenance)->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('faults.store'), [
            'device_id' => $device->id,
            'fault_type_id' => FaultType::factory()->create()->id,
            'description' => 'The keyboard is missing keys.',
            'severity' => FaultSeverity::Low->value,
        ]);

        $this->assertSame(DeviceStatus::UnderMaintenance, $device->refresh()->status);
    }

    public function test_store_requires_every_field(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('faults.store'), [])
            ->assertSessionHasErrors(['device_id', 'fault_type_id', 'description', 'severity']);
    }

    public function test_store_rejects_an_unknown_severity(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('faults.store'), [
                'device_id' => Device::factory()->create()->id,
                'fault_type_id' => FaultType::factory()->create()->id,
                'description' => 'The screen stays black.',
                'severity' => 'catastrophic',
            ])
            ->assertSessionHasErrors(['severity' => 'The selected severity is invalid.']);
    }

    public function test_reporter_edits_their_pending_fault(): void
    {
        $reporter = User::factory()->supervisor()->create();
        $fault = Fault::factory()->for($reporter, 'reporter')->create();
        $fault->device->lab->update(['supervisor_id' => $reporter->id]);

        $this->actingAs($reporter)
            ->put(route('faults.update', $fault), [
                'fault_type_id' => $fault->fault_type_id,
                'description' => 'Corrected description.',
                'severity' => FaultSeverity::Critical->value,
            ])
            ->assertRedirect(route('faults.show', $fault));

        $fault->refresh();

        $this->assertSame('Corrected description.', $fault->description);
        $this->assertSame(FaultSeverity::Critical, $fault->severity);
    }

    public function test_reporter_is_forbidden_from_editing_a_fault_that_is_being_repaired(): void
    {
        $reporter = User::factory()->supervisor()->create();
        $fault = Fault::factory()->inProgress()->for($reporter, 'reporter')->create();
        $fault->device->lab->update(['supervisor_id' => $reporter->id]);

        $this->actingAs($reporter)
            ->put(route('faults.update', $fault), [
                'fault_type_id' => $fault->fault_type_id,
                'description' => 'Corrected description.',
                'severity' => FaultSeverity::Critical->value,
            ])
            ->assertForbidden();
    }

    public function test_user_is_forbidden_from_editing_a_fault_reported_by_someone_else(): void
    {
        $fault = Fault::factory()->create();

        $this->actingAs($this->technicianIn($fault->device->lab))
            ->get(route('faults.edit', $fault))
            ->assertForbidden();
    }

    public function test_deleting_the_only_open_fault_returns_the_device_to_working(): void
    {
        $device = Device::factory()->withStatus(DeviceStatus::Faulty)->create();
        $fault = Fault::factory()->for($device)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('faults.destroy', $fault))
            ->assertRedirect(route('faults.index'));

        $this->assertModelMissing($fault);
        $this->assertSame(DeviceStatus::Working, $device->refresh()->status);
    }

    public function test_technician_is_forbidden_from_deleting_faults(): void
    {
        $fault = Fault::factory()->create();

        $this->actingAs($this->technicianIn($fault->device->lab))
            ->delete(route('faults.destroy', $fault))
            ->assertForbidden();

        $this->assertModelExists($fault);
    }

    public function test_index_counts_faults_by_status_regardless_of_the_filter(): void
    {
        Fault::factory()->create();
        Fault::factory()->inProgress()->create();
        Fault::factory()->resolved()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('faults.index', ['status' => FaultStatus::Pending->value]))
            ->assertViewHas('stats', ['total' => 4, 'pending' => 1, 'in_progress' => 1, 'resolved' => 2, 'unrepairable' => 0])
            ->assertViewHas('devices', fn ($devices): bool => $devices->count() === 4);
    }
}
