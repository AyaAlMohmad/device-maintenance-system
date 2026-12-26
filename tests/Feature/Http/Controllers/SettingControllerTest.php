<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Fault;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_fall_back_to_their_defaults(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertViewIs('settings.edit')
            ->assertViewHas('settings', Setting::DEFAULTS);
    }

    #[TestWith([UserRole::Supervisor])]
    #[TestWith([UserRole::Technician])]
    public function test_non_admins_are_forbidden_from_viewing_or_changing_settings(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('settings.edit'))->assertForbidden();
        $this->put(route('settings.update'), ['institute_name' => 'Other', 'timezone' => 'UTC'])->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_admin_saves_settings_and_the_institute_name_is_used_in_the_layouts(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('dashboard'))->assertSee(Setting::DEFAULTS['institute_name']);

        $this->put(route('settings.update'), [
            'institute_name' => 'Homs Institute',
            'email' => 'info@example.edu',
            'phone' => '031-1234567',
            'timezone' => 'Asia/Amman',
        ])->assertRedirect(route('settings.edit'))->assertSessionHas('success', 'The settings were saved.');

        $this->assertSame('info@example.edu', Setting::values()['email']);
        $this->assertSame('Asia/Amman', Setting::values()['timezone']);
        $this->get(route('dashboard'))->assertSee('Homs Institute');

        $this->post(route('logout'));
        $this->get(route('login'))->assertSee('Homs Institute');
    }

    public function test_update_rejects_an_unlisted_timezone_and_a_missing_name(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('settings.update'), ['timezone' => 'Mars/Olympus'])
            ->assertSessionHasErrors(['institute_name', 'timezone']);
    }

    public function test_times_are_shown_in_the_institutes_timezone(): void
    {
        $this->travelTo('2027-03-01 22:30:00');
        $user = User::factory()->admin()->create();
        $comment = Fault::factory()->create()->comments()->create(['user_id' => $user->id, 'body' => 'Late note']);

        $this->actingAs($user)
            ->get(route('faults.show', $comment->commentable))
            ->assertSee('2027-03-02 01:30');
    }
}
