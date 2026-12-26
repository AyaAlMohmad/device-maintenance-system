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

    public function test_technicians_are_forbidden_from_managing_users(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $colleague = User::factory()->managedBy($supervisor)->create();
        $this->actingAs(User::factory()->managedBy($supervisor)->create());

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), $this->payload())->assertForbidden();
        $this->get(route('users.edit', $colleague))->assertForbidden();
        $this->put(route('users.update', $colleague), $this->payload())->assertForbidden();
        $this->delete(route('users.destroy', $colleague))->assertForbidden();

        $this->assertModelExists($colleague);
        $this->assertDatabaseCount('users', 3);
    }

    #[TestWith([UserRole::Supervisor])]
    #[TestWith([UserRole::Technician])]
    public function test_admin_creates_supervisors_and_technicians(UserRole $role): void
    {
        $supervisor = User::factory()->supervisor()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), $this->payload(['role' => $role->value, 'manager_id' => $supervisor->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'omar@example.com')->sole();

        $this->assertSame($role, $user->role);
        $this->assertSame($role === UserRole::Technician ? $supervisor->id : null, $user->manager_id);
    }

    public function test_admin_cannot_create_an_admin_or_promote_anyone_to_admin(): void
    {
        $technician = User::factory()->technician()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('users.store'), $this->payload(['role' => UserRole::Admin->value]))
            ->assertSessionHasErrors(['role' => 'The selected role is invalid.']);
        $this->put(route('users.update', $technician), $this->payload(['role' => UserRole::Admin->value]))
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Technician, $technician->refresh()->role);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_edit_another_admin_but_not_change_their_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->put(route('users.update', $other), $this->payload(['role' => UserRole::Admin->value]))
            ->assertSessionHasNoErrors();
        $this->put(route('users.update', $admin), $this->payload(['email' => 'me@example.com', 'role' => UserRole::Supervisor->value]))
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Admin, $admin->refresh()->role);
    }

    public function test_the_manager_must_be_a_supervisor(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), $this->payload(['manager_id' => User::factory()->technician()->create()->id]))
            ->assertSessionHasErrors('manager_id');
    }

    public function test_supervisor_creates_a_technician_who_belongs_to_them(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $other = User::factory()->supervisor()->create();

        $this->actingAs($supervisor)
            ->post(route('users.store'), $this->payload(['manager_id' => $other->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($supervisor->id, User::where('email', 'omar@example.com')->sole()->manager_id);
    }

    #[TestWith([UserRole::Admin])]
    #[TestWith([UserRole::Supervisor])]
    public function test_supervisor_cannot_create_or_promote_to_other_roles(UserRole $role): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $technician = User::factory()->managedBy($supervisor)->create();
        $this->actingAs($supervisor);

        $this->post(route('users.store'), $this->payload(['role' => $role->value]))
            ->assertSessionHasErrors('role');
        $this->put(route('users.update', $technician), $this->payload(['role' => $role->value]))
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Technician, $technician->refresh()->role);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_supervisor_updates_their_technician_without_moving_them(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $technician = User::factory()->managedBy($supervisor)->create();

        $this->actingAs($supervisor)
            ->put(route('users.update', $technician), $this->payload(['manager_id' => User::factory()->supervisor()->create()->id]))
            ->assertSessionHasNoErrors();

        $technician->refresh();

        $this->assertSame('Omar', $technician->name);
        $this->assertSame($supervisor->id, $technician->manager_id);
    }

    public function test_supervisor_cannot_touch_accounts_that_are_not_their_technicians(): void
    {
        $others = [
            User::factory()->managedBy(User::factory()->supervisor()->create())->create(),
            User::factory()->technician()->create(),
            User::factory()->admin()->create(),
        ];
        $this->actingAs(User::factory()->supervisor()->create());

        foreach ($others as $user) {
            $this->get(route('users.edit', $user))->assertForbidden();
            $this->put(route('users.update', $user), $this->payload())->assertForbidden();
            $this->delete(route('users.destroy', $user))->assertForbidden();
            $this->assertModelExists($user);
        }
    }

    public function test_supervisor_deletes_their_technician(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $technician = User::factory()->managedBy($supervisor)->create();

        $this->actingAs($supervisor)
            ->delete(route('users.destroy', $technician))
            ->assertRedirect(route('users.index'));

        $this->assertModelMissing($technician);
    }

    public function test_supervisor_only_lists_their_own_technicians(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $own = User::factory()->managedBy($supervisor)->create();
        User::factory()->managedBy(User::factory()->supervisor()->create())->create();
        User::factory()->admin()->create();

        $this->actingAs($supervisor)
            ->get(route('users.index'))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->sole()->is($own));
    }

    public function test_changing_a_supervisors_role_releases_their_technicians(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $technician = User::factory()->managedBy($supervisor)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $supervisor), $this->payload(['role' => UserRole::Technician->value]))
            ->assertSessionHasNoErrors();

        $this->assertNull($technician->refresh()->manager_id);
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

    public function test_admin_suspends_a_user_and_sets_their_username_and_department(): void
    {
        $user = User::factory()->technician()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'username' => 'a.hasan',
                'department' => 'Electronics',
                'is_active' => '0',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertFalse($user->is_active);
        $this->assertSame('a.hasan', $user->username);
        $this->assertSame('Electronics', $user->department);
    }

    public function test_admin_cannot_suspend_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role->value, 'is_active' => '0'])
            ->assertSessionHasErrors(['is_active' => 'You cannot deactivate your own account.']);

        $this->assertTrue($admin->refresh()->is_active);
    }

    #[TestWith(['taken'])]
    #[TestWith(['name@host'])]
    public function test_store_rejects_a_taken_or_malformed_username(string $username): void
    {
        User::factory()->create(['username' => 'taken']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('users.store'), ['username' => $username])
            ->assertSessionHasErrors('username');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Omar',
            'email' => 'omar@example.com',
            'role' => UserRole::Technician->value,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            ...$overrides,
        ];
    }
}
