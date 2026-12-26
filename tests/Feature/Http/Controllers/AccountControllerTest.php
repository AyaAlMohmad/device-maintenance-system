<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\DeviceReplacementReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->delete(route('account.destroy'))->assertRedirect(route('login'));
    }

    #[TestWith([UserRole::Admin])]
    #[TestWith([UserRole::Supervisor])]
    #[TestWith([UserRole::Technician])]
    public function test_every_role_can_open_their_account(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertViewIs('account.edit')
            ->assertViewHas('user', fn (User $shown): bool => $shown->is($user))
            ->assertSee('value="'.$role->label().'" disabled', false)
            ->assertSee('href="'.route('account.edit').'"', false);
    }

    public function test_a_technician_sees_their_supervisor(): void
    {
        $supervisor = User::factory()->supervisor()->create(['name' => 'Huda']);

        $this->actingAs(User::factory()->managedBy($supervisor)->create())
            ->get(route('account.edit'))
            ->assertSee('value="Huda" disabled', false);
    }

    public function test_admins_reach_system_settings_through_the_tabs_only(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->assertSame(1, substr_count($this->get(route('account.edit'))->getContent(), 'href="'.route('settings.edit').'"'));
        $this->get(route('dashboard'))->assertDontSee('href="'.route('settings.edit').'"', false);
    }

    public function test_a_user_updates_their_profile_but_not_their_permissions(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $user = User::factory()->managedBy($supervisor)->create();

        $this->actingAs($user)
            ->patch(route('account.update'), [
                'name' => 'Sara',
                'username' => 'sara.k',
                'email' => 'sara@example.com',
                'department' => 'Networks',
                'role' => UserRole::Admin->value,
                'manager_id' => null,
                'is_active' => '0',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success', 'Your account was updated.');

        $user->refresh();

        $this->assertSame(['Sara', 'sara.k', 'sara@example.com', 'Networks'], [$user->name, $user->username, $user->email, $user->department]);
        $this->assertSame(UserRole::Technician, $user->role);
        $this->assertSame($supervisor->id, $user->manager_id);
        $this->assertTrue($user->is_active);
    }

    public function test_update_rejects_another_users_email_and_username(): void
    {
        User::factory()->create(['email' => 'taken@example.com', 'username' => 'taken']);

        $this->actingAs(User::factory()->create())
            ->patch(route('account.update'), ['name' => 'Sara', 'email' => 'taken@example.com', 'username' => 'taken'])
            ->assertSessionHasErrors(['email', 'username']);
    }

    public function test_changing_the_password_keeps_the_user_signed_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('brand-new-password', $user->refresh()->password));
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_deleting_the_account_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('account.destroy'), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('deleteAccount', 'current_password');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }

    #[TestWith([UserRole::Supervisor])]
    #[TestWith([UserRole::Technician])]
    public function test_a_user_deletes_their_account_and_their_records_remain(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $technician = User::factory()->create(['role' => UserRole::Technician, 'manager_id' => $role === UserRole::Supervisor ? $user->id : null]);
        $lab = Lab::factory()->create(['supervisor_id' => $user->id]);
        $fault = Fault::factory()->assignedTo($user)->create(['reported_by' => $user->id]);
        $maintenance = Maintenance::factory()->create(['technician_id' => $user->id]);
        $fault->comments()->create(['user_id' => $user->id, 'body' => 'Mine']);
        $user->notify(new DeviceReplacementReminder($fault->device));

        $this->actingAs($user)
            ->delete(route('account.destroy'), ['current_password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your account was deleted.');

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $user->id]);
        $this->assertDatabaseCount('comments', 0);
        $this->assertNull($lab->refresh()->supervisor_id);
        $this->assertNull($maintenance->refresh()->technician_id);
        $this->assertNull($technician->refresh()->manager_id);
        $this->assertNull($fault->refresh()->reported_by);
        $this->assertNull($fault->assigned_to);
        $this->actingAs(User::factory()->admin()->create())->get(route('faults.show', $fault))->assertOk();
    }

    public function test_the_last_active_admin_cannot_delete_their_account(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->inactive()->create();

        $this->actingAs($admin)
            ->delete(route('account.destroy'), ['current_password' => 'password'])
            ->assertSessionHasErrorsIn('deleteAccount', 'account');

        $this->assertModelExists($admin);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_admin_can_delete_their_account_when_another_admin_remains(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('account.destroy'), ['current_password' => 'password'])
            ->assertRedirect(route('login'));

        $this->assertModelMissing($admin);
    }
}
