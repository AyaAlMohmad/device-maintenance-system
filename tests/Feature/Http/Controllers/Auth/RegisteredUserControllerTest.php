<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{UserRole}>
     */
    public static function roles(): array
    {
        return collect(UserRole::cases())
            ->mapWithKeys(fn (UserRole $role): array => [$role->value => [$role]])
            ->all();
    }

    #[DataProvider('roles')]
    public function test_registration_creates_a_user_with_the_chosen_role_and_logs_them_in(UserRole $role): void
    {
        $this->post(route('register.store'), $this->payload(['role' => $role->value]))
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'sara@example.com')->sole();

        $this->assertSame($role, $user->role);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_an_unknown_role(): void
    {
        $this->post(route('register.store'), $this->payload(['role' => 'owner']))
            ->assertSessionHasErrors(['role' => 'The selected role is invalid.']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_email_that_is_already_taken(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->post(route('register.store'), $this->payload())
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);
    }

    public function test_registration_rejects_a_mismatched_password_confirmation(): void
    {
        $this->post(route('register.store'), $this->payload(['password_confirmation' => 'different']))
            ->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => UserRole::Supervisor->value,
            ...$overrides,
        ];
    }
}
