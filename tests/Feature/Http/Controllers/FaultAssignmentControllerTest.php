<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Fault;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_a_fault_to_a_technician(): void
    {
        $technician = User::factory()->technician()->create();
        $fault = Fault::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.assignment.update', $fault), ['assigned_to' => $technician->id])
            ->assertRedirect(route('faults.show', $fault))
            ->assertSessionHas('success', 'The fault assignment was updated.');

        $this->assertSame($technician->id, $fault->refresh()->assigned_to);
    }

    public function test_admin_removes_an_assignment_by_sending_an_empty_value(): void
    {
        $fault = Fault::factory()->assignedTo(User::factory()->technician()->create())->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.assignment.update', $fault), ['assigned_to' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($fault->refresh()->assigned_to);
    }

    public function test_assigning_a_fault_to_a_user_who_is_not_a_technician_is_rejected(): void
    {
        $fault = Fault::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('faults.assignment.update', $fault), ['assigned_to' => User::factory()->supervisor()->create()->id])
            ->assertSessionHasErrors(['assigned_to' => 'The selected assigned lab staff is invalid.']);

        $this->assertNull($fault->refresh()->assigned_to);
    }

    public function test_technician_is_forbidden_from_assigning_faults(): void
    {
        $technician = User::factory()->technician()->create();
        $fault = Fault::factory()->create();

        $this->actingAs($technician)
            ->patch(route('faults.assignment.update', $fault), ['assigned_to' => $technician->id])
            ->assertForbidden();

        $this->actingAs($this->technicianIn($fault->device->lab))
            ->patch(route('faults.assignment.update', $fault), ['assigned_to' => $technician->id])
            ->assertForbidden();
    }
}
