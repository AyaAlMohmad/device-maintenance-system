<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\FaultStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FaultStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_starting_an_unassigned_fault_takes_it_and_puts_the_device_under_maintenance(): void
    {
        $device = Device::factory()->withStatus(DeviceStatus::Faulty)->create();
        $technician = $this->technicianIn($device->lab);
        $fault = Fault::factory()->for($device)->create();

        $this->actingAs($technician)
            ->patch(route('faults.status.update', $fault), ['status' => FaultStatus::InProgress->value])
            ->assertRedirect(route('faults.show', $fault))
            ->assertSessionHas('success', 'The fault status was updated.');

        $fault->refresh();

        $this->assertSame(FaultStatus::InProgress, $fault->status);
        $this->assertSame($technician->id, $fault->assigned_to);
        $this->assertNull($fault->resolved_at);
        $this->assertSame(DeviceStatus::UnderMaintenance, $device->refresh()->status);
    }

    public function test_resolving_the_last_open_fault_returns_the_device_to_working(): void
    {
        $this->freezeSecond();
        $technician = User::factory()->technician()->create();
        $device = Device::factory()->withStatus(DeviceStatus::UnderMaintenance)->create();
        $fault = Fault::factory()->inProgress()->assignedTo($technician)->for($device)->create();

        $this->actingAs($technician)->patch(route('faults.status.update', $fault), [
            'status' => FaultStatus::Resolved->value,
            'resolution_notes' => 'Replaced the power supply.',
        ])->assertSessionHasNoErrors();

        $fault->refresh();

        $this->assertSame(FaultStatus::Resolved, $fault->status);
        $this->assertSame('Replaced the power supply.', $fault->resolution_notes);
        $this->assertTrue(now()->equalTo($fault->resolved_at));
        $this->assertSame(DeviceStatus::Working, $device->refresh()->status);
    }

    public function test_resolving_one_fault_keeps_the_device_faulty_while_another_is_pending(): void
    {
        $device = Device::factory()->withStatus(DeviceStatus::UnderMaintenance)->create();
        $fault = Fault::factory()->inProgress()->for($device)->create();
        Fault::factory()->for($device)->create();

        $this->actingAs(User::factory()->admin()->create())->patch(route('faults.status.update', $fault), [
            'status' => FaultStatus::Resolved->value,
            'resolution_notes' => 'Reinstalled the operating system.',
        ]);

        $this->assertSame(DeviceStatus::Faulty, $device->refresh()->status);
    }

    public function test_marking_a_fault_unrepairable_takes_the_device_out_of_service(): void
    {
        $device = Device::factory()->withStatus(DeviceStatus::UnderMaintenance)->create();
        $fault = Fault::factory()->inProgress()->for($device)->create();

        $this->actingAs(User::factory()->admin()->create())->patch(route('faults.status.update', $fault), [
            'status' => FaultStatus::Unrepairable->value,
            'resolution_notes' => 'The motherboard is burnt.',
        ]);

        $this->assertSame(FaultStatus::Unrepairable, $fault->refresh()->status);
        $this->assertSame(DeviceStatus::OutOfService, $device->refresh()->status);
    }

    public function test_reopening_a_resolved_fault_clears_its_resolution_time(): void
    {
        $fault = Fault::factory()->resolved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.status.update', $fault), ['status' => FaultStatus::Pending->value]);

        $this->assertNull($fault->refresh()->resolved_at);
        $this->assertSame(DeviceStatus::Faulty, $fault->device->refresh()->status);
    }

    #[TestWith([FaultStatus::Resolved], 'resolved')]
    #[TestWith([FaultStatus::Unrepairable], 'unrepairable')]
    public function test_closing_a_fault_requires_resolution_notes(FaultStatus $status): void
    {
        $fault = Fault::factory()->inProgress()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.status.update', $fault), ['status' => $status->value])
            ->assertSessionHasErrors(['resolution_notes' => 'The resolution notes field is required.']);

        $this->assertSame(FaultStatus::InProgress, $fault->refresh()->status);
    }

    public function test_update_rejects_an_unknown_status(): void
    {
        $fault = Fault::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.status.update', $fault), ['status' => 'archived'])
            ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);
    }

    public function test_supervisor_changes_a_fault_status_only_in_their_own_lab(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $own = Fault::factory()->create();
        $own->device->lab->update(['supervisor_id' => $supervisor->id]);
        $other = Fault::factory()->create();

        $this->actingAs($supervisor)
            ->patch(route('faults.status.update', $own), ['status' => FaultStatus::InProgress->value])
            ->assertRedirect();
        $this->patch(route('faults.status.update', $other), ['status' => FaultStatus::InProgress->value])
            ->assertForbidden();

        $this->assertSame(FaultStatus::InProgress, $own->refresh()->status);
        $this->assertNull($own->assigned_to);
        $this->assertSame(FaultStatus::Pending, $other->refresh()->status);
    }

    public function test_technician_is_forbidden_from_progressing_a_fault_assigned_to_a_colleague(): void
    {
        $fault = Fault::factory()->assignedTo(User::factory()->technician()->create())->create();

        $this->actingAs($this->technicianIn($fault->device->lab))
            ->patch(route('faults.status.update', $fault), ['status' => FaultStatus::InProgress->value])
            ->assertForbidden();
    }
}
