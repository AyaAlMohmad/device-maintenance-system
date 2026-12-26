<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\CalibrationResult;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceCompletionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_technician_completing_their_one_off_maintenance_schedules_nothing(): void
    {
        $this->freezeSecond();
        $maintenance = Maintenance::factory()->create();
        $technician = $this->technicianIn($maintenance->device->lab);
        $maintenance->update(['technician_id' => $technician->id]);

        $this->actingAs($technician)
            ->post(route('maintenances.completion.store', $maintenance), ['notes' => 'Cleaned the fans.'])
            ->assertRedirect(route('maintenances.show', $maintenance))
            ->assertSessionHas('success', 'The maintenance was marked as completed.');

        $maintenance->refresh();

        $this->assertSame(MaintenanceStatus::Completed, $maintenance->status);
        $this->assertSame('Cleaned the fans.', $maintenance->notes);
        $this->assertSame($technician->id, $maintenance->technician_id);
        $this->assertTrue(now()->equalTo($maintenance->completed_at));
        $this->assertDatabaseCount('maintenances', 1);
    }

    public function test_completing_a_periodic_maintenance_schedules_the_next_one_after_the_interval(): void
    {
        $this->travelTo('2027-03-01 10:00:00');
        $technician = User::factory()->technician()->create();
        $maintenance = Maintenance::factory()->overdue()->recurring(30)->create(['technician_id' => $technician->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance))
            ->assertSessionHas('success', 'The maintenance was completed. The next one is scheduled for 2027-03-31.');

        $next = Maintenance::whereKeyNot($maintenance->id)->sole();

        $this->assertSame(MaintenanceStatus::Scheduled, $next->status);
        $this->assertSame('2027-03-31', $next->scheduled_date->toDateString());
        $this->assertSame($maintenance->device_id, $next->device_id);
        $this->assertSame($technician->id, $next->technician_id);
        $this->assertSame($maintenance->title, $next->title);
        $this->assertSame(30, $next->interval_days);
        $this->assertNull($next->completed_at);
    }

    public function test_completing_a_calibration_requires_a_result(): void
    {
        $maintenance = Maintenance::factory()->calibration()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance))
            ->assertSessionHasErrors('result');

        $this->assertSame(MaintenanceStatus::Scheduled, $maintenance->refresh()->status);
    }

    public function test_completing_a_calibration_records_result_and_cost_and_schedules_another_calibration(): void
    {
        $maintenance = Maintenance::factory()->calibration()->recurring(180)->create();

        $technician = $this->technicianIn($maintenance->device->lab);
        $maintenance->update(['technician_id' => $technician->id]);

        $this->actingAs($technician)
            ->post(route('maintenances.completion.store', $maintenance), ['result' => 'adjusted', 'cost' => '150.50'])
            ->assertSessionHasNoErrors();

        $maintenance->refresh();
        $next = Maintenance::whereKeyNot($maintenance->id)->sole();

        $this->assertSame(CalibrationResult::Adjusted, $maintenance->result);
        $this->assertSame('150.50', $maintenance->cost);
        $this->assertSame(MaintenanceType::Calibration, $next->type);
        $this->assertNull($next->result);
        $this->assertNull($next->cost);
    }

    public function test_completing_preventive_maintenance_ignores_a_calibration_result(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance), ['result' => 'passed', 'cost' => 20])
            ->assertSessionHasNoErrors();

        $this->assertNull($maintenance->refresh()->result);
        $this->assertSame('20.00', $maintenance->cost);
    }

    public function test_completion_rejects_a_negative_cost(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance), ['cost' => -1])
            ->assertSessionHasErrors('cost');
    }

    public function test_completing_an_already_completed_maintenance_is_forbidden(): void
    {
        $maintenance = Maintenance::factory()->recurring()->completed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance))
            ->assertForbidden();

        $this->assertDatabaseCount('maintenances', 1);
    }

    public function test_supervisor_is_forbidden_from_completing_maintenances_of_other_labs(): void
    {
        $maintenance = Maintenance::factory()->create();

        $this->actingAs(User::factory()->supervisor()->create())
            ->post(route('maintenances.completion.store', $maintenance))
            ->assertForbidden();

        $this->assertSame(MaintenanceStatus::Scheduled, $maintenance->refresh()->status);
    }

    public function test_work_in_progress_can_be_completed_and_recurs_with_its_category(): void
    {
        $maintenance = Maintenance::factory()->inProgress()->recurring()->create(['category' => MaintenanceCategory::Cleaning]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance))
            ->assertSessionHasNoErrors();

        $next = Maintenance::whereKeyNot($maintenance->id)->sole();

        $this->assertSame(MaintenanceStatus::Completed, $maintenance->refresh()->status);
        $this->assertSame(MaintenanceStatus::Scheduled, $next->status);
        $this->assertSame(MaintenanceCategory::Cleaning, $next->category);
    }

    public function test_completing_a_calibration_records_who_performed_it(): void
    {
        $maintenance = Maintenance::factory()->calibration()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('maintenances.completion.store', $maintenance), ['result' => 'passed', 'performed_by' => 'National lab'])
            ->assertSessionHasNoErrors();

        $this->assertSame('National lab', $maintenance->refresh()->performed_by);
    }
}
