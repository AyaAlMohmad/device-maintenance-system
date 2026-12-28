<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\Lab;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lab_id' => Lab::factory(),
            'name' => 'PC-'.fake()->unique()->numberBetween(1, 99999),
            'type' => DeviceType::Computer,
            'brand' => fake()->randomElement(['Dell', 'HP', 'Lenovo', 'Asus', 'Acer']),
            'model' => fake()->bothify('??-####'),
            'serial_number' => fake()->unique()->bothify('SN-########'),
            'purchase_date' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'expected_lifetime_years' => fake()->numberBetween(6, 10),
            'status' => DeviceStatus::Working,
            'in_service_date' => null,
            'warranty_expires_on' => null,
            'warranty_info' => null,
            'location' => null,
        ];
    }

    public function withStatus(DeviceStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
