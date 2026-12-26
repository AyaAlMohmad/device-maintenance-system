<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->bothify('user_########'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Supervisor,
            'manager_id' => null,
            'department' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    public function supervisor(): static
    {
        return $this->state(['role' => UserRole::Supervisor]);
    }

    public function technician(): static
    {
        return $this->state(['role' => UserRole::Technician]);
    }

    public function managedBy(User $supervisor): static
    {
        return $this->technician()->state(['manager_id' => $supervisor->id]);
    }

    /**
     * A technician of the first lab's supervisor, given access to the labs.
     */
    public function assignedToLabs(Lab ...$labs): static
    {
        return $this->technician()
            ->state(['manager_id' => $labs[0]->supervisor_id])
            ->afterCreating(fn (User $user) => $user->assignedLabs()->attach(array_column($labs, 'id')));
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
