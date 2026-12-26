<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\CalibrationResult;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin'])]
    #[TestWith(['supervisor'])]
    #[TestWith(['admin'])]
    #[TestWith(['supervisor'])]
    #[TestWith(['technician'])]
    public function test_every_role_views_reports(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewIs('reports.index');
    }

    public function test_costs_and_counts_cover_only_completed_work_in_the_date_range(): void
    {
        $this->completedOn('2027-01-10', ['cost' => 100]);
        $this->completedOn('2027-02-28', ['cost' => 50.5, 'type' => MaintenanceType::Calibration, 'result' => CalibrationResult::Failed]);
        $this->completedOn('2026-12-31', ['cost' => 999]);
        $this->completedOn('2027-03-01', ['cost' => 999]);
        Maintenance::factory()->create(['cost' => 999]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index', ['from' => '2027-01-01', 'to' => '2027-02-28']))
            ->assertViewHas('maintenanceCostTotal', 150.5)
            ->assertViewHas('maintenanceCostByType', fn ($costs): bool => $costs->all() === ['preventive' => 100.0, 'corrective' => 0.0, 'calibration' => 50.5])
            ->assertViewHas('maintenanceCostByMonth', fn ($costs): bool => $costs->all() === ['2027-01' => 100.0, '2027-02' => 50.5])
            ->assertViewHas('completedMaintenances', 1)
            ->assertViewHas('completedCalibrations', 1)
            ->assertViewHas('calibrationsByResult', ['passed' => 0, 'adjusted' => 0, 'failed' => 1]);
    }

    public function test_most_faulty_devices_are_ranked_by_faults_reported_in_the_range(): void
    {
        $this->travelTo('2027-06-15');
        [$worst, $other, $healthy] = Device::factory()->count(3)->create();
        Fault::factory()->count(2)->for($worst)->create();
        Fault::factory()->for($other)->create();
        Fault::factory()->for($healthy)->create(['created_at' => '2025-01-01']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index'))
            ->assertViewHas('mostFaultyDevices', fn ($devices): bool => $devices->modelKeys() === [$worst->id, $other->id])
            ->assertViewHas('faultsBySeverity', ['low' => 0, 'medium' => 3, 'high' => 0, 'critical' => 0]);
    }

    public function test_range_defaults_to_the_year_before_the_end_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index', ['to' => '2025-05-01']))
            ->assertViewHas('filters', ['from' => '2024-05-01', 'to' => '2025-05-01']);
    }

    public function test_end_date_cannot_precede_start_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index', ['from' => '2027-02-01', 'to' => '2027-01-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_completed_corrective_work_counts_as_maintenance(): void
    {
        Maintenance::factory()->completed()->create(['type' => MaintenanceType::Corrective]);
        Maintenance::factory()->completed()->create();
        Maintenance::factory()->completed()->calibration()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index'))
            ->assertViewHas('completedMaintenances', 2)
            ->assertViewHas('completedCalibrations', 1);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function completedOn(string $date, array $attributes): Maintenance
    {
        return Maintenance::factory()->completed()->create(['completed_at' => "{$date} 12:00:00", ...$attributes]);
    }
}
