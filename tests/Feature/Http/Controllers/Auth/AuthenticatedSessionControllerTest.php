<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_page_renders_the_login_view(): void
    {
        $this->get(route('login'))->assertOk()->assertViewIs('auth.login');
    }

    public function test_valid_credentials_log_the_user_in_and_redirect_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_with_the_failed_message(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_logout_ends_the_session_and_redirects_to_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_users_can_log_in_with_their_username(): void
    {
        $user = User::factory()->create(['username' => 'm.ahmad']);

        $this->post(route('login.store'), ['email' => 'm.ahmad', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_suspended_users_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account is suspended. Please contact the administrator.']);

        $this->assertGuest();
    }

    public function test_a_wrong_password_does_not_reveal_that_an_account_is_suspended(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    }

    public function test_a_user_suspended_while_signed_in_is_logged_out(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_page_has_no_contact_block_until_contact_details_are_saved(): void
    {
        $this->get(route('login'))->assertDontSee('auth-contact', false);
    }

    public function test_login_page_links_to_the_saved_contact_details(): void
    {
        Setting::store(['email' => 'info@example.edu', 'phone' => '031 1234567']);

        $this->get(route('login'))
            ->assertSee('Contact us')
            ->assertSee('href="mailto:info@example.edu"', false)
            ->assertSee('href="tel:0311234567"', false);
    }
}
