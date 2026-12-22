<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_labs_with_their_device_counts(): void
    {
        $lab = Lab::factory()->create();
        Device::factory()->count(2)->for($lab)->create();

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('labs.index'))
            ->assertOk()
            ->assertViewIs('labs.index')
            ->assertViewHas('labs', fn ($labs): bool => $labs->sole()->is($lab) && $labs->sole()->devices_count === 2);
    }

    public function test_admin_creates_a_lab_with_a_supervisor(): void
    {
        $supervisor = User::factory()->supervisor()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('labs.store'), ['name' => 'Lab A', 'location' => 'Floor 1', 'supervisor_id' => $supervisor->id])
            ->assertRedirect(route('labs.show', Lab::sole()))
            ->assertSessionHas('success', 'The lab was created.');

        $this->assertDatabaseHas('labs', ['name' => 'Lab A', 'location' => 'Floor 1', 'supervisor_id' => $supervisor->id]);
    }

    public function test_store_rejects_a_supervisor_who_does_not_have_the_supervisor_role(): void
    {
        $technician = User::factory()->technician()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('labs.store'), ['name' => 'Lab A', 'supervisor_id' => $technician->id])
            ->assertSessionHasErrors(['supervisor_id' => 'The selected supervisor id is invalid.']);
    }

    public function test_supervisor_is_forbidden_from_creating_labs(): void
    {
        $this->actingAs(User::factory()->supervisor()->create())
            ->post(route('labs.store'), ['name' => 'Lab A'])
            ->assertForbidden();

        $this->assertDatabaseCount('labs', 0);
    }

    public function test_update_allows_keeping_the_same_name(): void
    {
        $lab = Lab::factory()->create(['name' => 'Lab A']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('labs.update', $lab), ['name' => 'Lab A', 'location' => 'Floor 2'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('labs.show', $lab));

        $this->assertSame('Floor 2', $lab->refresh()->location);
    }

    public function test_deleting_a_lab_that_still_has_devices_is_refused(): void
    {
        $lab = Lab::factory()->create();
        Device::factory()->for($lab)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('labs.show', $lab))
            ->delete(route('labs.destroy', $lab))
            ->assertRedirect(route('labs.show', $lab))
            ->assertSessionHas('error', 'This lab still contains devices. Move or delete them first.');

        $this->assertModelExists($lab);
    }

    public function test_admin_deletes_an_empty_lab(): void
    {
        $lab = Lab::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('labs.destroy', $lab))
            ->assertRedirect(route('labs.index'));

        $this->assertModelMissing($lab);
    }
}
