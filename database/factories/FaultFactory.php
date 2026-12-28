<?php

namespace Database\Factories;

use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fault>
 */
class FaultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'fault_type_id' => FaultType::factory(),
            'reported_by' => User::factory(),
            'description' => fake()->sentence(),
            'severity' => FaultSeverity::Medium,
            'status' => FaultStatus::Pending,
            'report_type' => FaultReportType::Breakdown,
            'occurred_at' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => FaultStatus::InProgress]);
    }

    public function resolved(): static
    {
        return $this->state([
            'status' => FaultStatus::Resolved,
            'resolution_notes' => fake()->sentence(),
            'resolved_at' => now(),
        ]);
    }

    public function assignedTo(User $technician): static
    {
        return $this->state(['assigned_to' => $technician->id]);
    }
}
