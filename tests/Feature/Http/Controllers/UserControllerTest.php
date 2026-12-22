<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([UserRole::Supervisor], 'supervisor')]
    #[TestWith([UserRole::Technician], 'technician')]
    public function test_non_admins_are_forbidden_from_listing_users(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_index_filters_users_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $technician = User::factory()->technician()->create();

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => UserRole::Technician->value]))
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertViewHas('users', fn ($users): bool => $users->sole()->is($technician));
    }

    public function test_admin_creates_a_user_with_a_hashed_password(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), [
                'name' => 'Omar',
                'email' => 'omar@example.com',
                'role' => UserRole::Technician->value,
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'The user was created.');

        $user = User::where('email', 'omar@example.com')->sole();

        $this->assertSame(UserRole::Technician, $user->role);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_store_requires_a_password(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), ['name' => 'Omar', 'email' => 'omar@example.com', 'role' => UserRole::Technician->value])
            ->assertSessionHasErrors(['password' => 'The password field is required.']);
    }

    public function test_updating_a_user_without_a_password_keeps_the_current_one(): void
    {
        $user = User::factory()->supervisor()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), ['name' => 'Renamed', 'email' => $user->email, 'role' => UserRole::Technician->value, 'password' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $user->refresh();

        $this->assertSame('Renamed', $user->name);
        $this->assertSame(UserRole::Technician, $user->role);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_updating_a_user_with_a_password_replaces_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);

        $this->assertTrue(Hash::check('brand-new-password', $user->refresh()->password));
    }

    public function test_admin_deletes_another_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertModelMissing($user);
    }

    public function test_admin_is_forbidden_from_deleting_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();

        $this->assertModelExists($admin);
    }
}
