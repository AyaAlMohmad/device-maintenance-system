<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Fault;
use App\Models\FaultType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_fault_type(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('fault-types.store'), ['name' => 'Screen failure'])
            ->assertRedirect(route('fault-types.index'))
            ->assertSessionHas('success', 'The fault type was created.');

        $this->assertDatabaseHas('fault_types', ['name' => 'Screen failure']);
    }

    public function test_technician_is_forbidden_from_creating_fault_types(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->post(route('fault-types.store'), ['name' => 'Screen failure'])
            ->assertForbidden();
    }

    public function test_store_rejects_a_duplicate_name(): void
    {
        FaultType::factory()->create(['name' => 'Screen failure']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('fault-types.store'), ['name' => 'Screen failure'])
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);
    }

    public function test_admin_renames_a_fault_type(): void
    {
        $faultType = FaultType::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('fault-types.update', $faultType), ['name' => 'Power supply'])
            ->assertRedirect(route('fault-types.index'));

        $this->assertSame('Power supply', $faultType->refresh()->name);
    }

    public function test_deleting_a_fault_type_used_by_faults_is_refused(): void
    {
        $faultType = FaultType::factory()->create();
        Fault::factory()->for($faultType)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('fault-types.destroy', $faultType))
            ->assertSessionHas('error', 'This fault type is used by reported faults and cannot be deleted.');

        $this->assertModelExists($faultType);
    }

    public function test_admin_deletes_an_unused_fault_type(): void
    {
        $faultType = FaultType::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('fault-types.destroy', $faultType))
            ->assertRedirect(route('fault-types.index'));

        $this->assertModelMissing($faultType);
    }
}
