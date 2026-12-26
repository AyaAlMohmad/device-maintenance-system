<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceStartControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_starts_their_own_work_but_not_unassigned_work(): void
    {
        $maintenance = Maintenance::factory()->create();
        $technician = $this->technicianIn($maintenance->device->lab);
        $unassigned = Maintenance::factory()->for($maintenance->device)->create();
        $maintenance->update(['technician_id' => $technician->id]);

        $this->actingAs($technician)
            ->patch(route('maintenances.start', $maintenance))
            ->assertRedirect(route('maintenances.show', $maintenance))
            ->assertSessionHas('success', 'The maintenance was started.');

        $maintenance->refresh();

        $this->assertSame(MaintenanceStatus::InProgress, $maintenance->status);
        $this->assertSame($technician->id, $maintenance->technician_id);
        $this->patch(route('maintenances.start', $unassigned))->assertForbidden();
    }

    public function test_supervisor_starts_work_only_in_their_own_lab(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $own = Maintenance::factory()->create();
        $own->device->lab->update(['supervisor_id' => $supervisor->id]);
        $other = Maintenance::factory()->create();

        $this->actingAs($supervisor)->patch(route('maintenances.start', $own))->assertRedirect();
        $this->patch(route('maintenances.start', $other))->assertForbidden();

        $this->assertSame(MaintenanceStatus::InProgress, $own->refresh()->status);
        $this->assertNull($own->technician_id);
        $this->assertSame(MaintenanceStatus::Scheduled, $other->refresh()->status);
    }

    public function test_technician_cannot_start_another_technicians_work(): void
    {
        $maintenance = Maintenance::factory()->create(['technician_id' => User::factory()->technician()->create()->id]);

        $this->actingAs($this->technicianIn($maintenance->device->lab))
            ->patch(route('maintenances.start', $maintenance))
            ->assertForbidden();
    }

    public function test_only_scheduled_work_can_be_started(): void
    {
        $maintenance = Maintenance::factory()->completed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('maintenances.start', $maintenance))
            ->assertForbidden();
    }
}
