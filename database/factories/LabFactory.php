<?php

namespace Database\Factories;

use App\Models\Lab;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lab>
 */
class LabFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Lab '.fake()->unique()->numberBetween(1, 9999),
            'location' => fake()->optional()->bothify('Building ?, Floor #'),
            'description' => fake()->optional()->sentence(),
            'department_id' => null,
        ];
    }
}
