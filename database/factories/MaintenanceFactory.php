<?php

namespace Database\Factories;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Maintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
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
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'scheduled_date' => today()->addDays(3),
            'status' => MaintenanceStatus::Scheduled,
            'spare_parts' => null,
            'fault_id' => null,
        ];
    }

    public function calibration(): static
    {
        return $this->state(['type' => MaintenanceType::Calibration]);
    }

    public function inProgress(): static
    {
        return $this->state(['status' => MaintenanceStatus::InProgress]);
    }

    public function overdue(): static
    {
        return $this->state(['scheduled_date' => today()->subDays(3)]);
    }

    public function recurring(int $intervalDays = 30): static
    {
        return $this->state(['interval_days' => $intervalDays]);
    }

    public function completed(): static
    {
        return $this->state([
            'status' => MaintenanceStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
