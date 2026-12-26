<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * One supervisor with labs A and B, a technician T1 on A and T2 on B.
 */
class LabAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private Lab $labA;

    private Lab $labB;

    private Device $deviceA;

    private Device $deviceB;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supervisor = User::factory()->supervisor()->create();
        [$this->labA, $this->labB] = Lab::factory()->count(2)->for($this->supervisor, 'supervisor')
            ->sequence(['name' => 'Lab A'], ['name' => 'Lab B'])->create();
        $this->deviceA = Device::factory()->for($this->labA)->create(['name' => 'Device-A']);
        $this->deviceB = Device::factory()->for($this->labB)->create(['name' => 'Device-B']);
        $this->first = User::factory()->assignedToLabs($this->labA)->create();
        $this->second = User::factory()->assignedToLabs($this->labB)->create();
    }

    public function test_technician_sees_only_their_labs_and_tasks(): void
    {
        $mine = Maintenance::factory()->for($this->deviceA)->create(['technician_id' => $this->first->id]);
        $theirs = Maintenance::factory()->for($this->deviceA)->create(['technician_id' => $this->second->id]);
        Maintenance::factory()->for($this->deviceA)->create();
        $open = Fault::factory()->for($this->deviceA)->create();
        Fault::factory()->for($this->deviceA)->assignedTo($this->second)->create();
        $reported = Fault::factory()->for($this->deviceA)->assignedTo($this->second)->create(['reported_by' => $this->first->id]);
        Fault::factory()->for($this->deviceB)->create();
        $this->actingAs($this->first);

        $this->get(route('labs.index'))->assertViewHas('labs', fn ($labs): bool => $labs->sole()->is($this->labA));
        $this->get(route('devices.index'))->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($this->deviceA));
        $this->get(route('maintenances.index'))->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($mine));
        $this->get(route('faults.index'))->assertViewHas('faults', fn ($faults): bool => $faults->pluck('id')->sort()->values()->all() === [$open->id, $reported->id]);
        $this->get(route('devices.show', $this->deviceA))
            ->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($mine))
            ->assertViewHas('faults', fn ($faults): bool => $faults->count() === 2);
        $this->get(route('dashboard'))->assertViewHas('stats', fn (array $stats): bool => [$stats['labs'], $stats['devices'], $stats['open_faults'], $stats['upcoming_maintenances']] === [1, 1, 2, 1]);
        $this->get(route('reports.index'))
            ->assertViewHas('devicesByStatus', fn (array $counts): bool => array_sum($counts) === 1)
            ->assertViewHas('faultsBySeverity', fn (array $counts): bool => array_sum($counts) === 2)
            ->assertViewHas('mostFaultyDevices', fn ($devices): bool => $devices->sole()->faults_count === 2)
            ->assertSee('Only your assigned labs and tasks are shown.');

        foreach ([route('labs.show', $this->labB), route('devices.show', $this->deviceB), route('maintenances.show', $theirs)] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post(route('faults.store'), ['device_id' => $this->deviceB->id])->assertSessionHasErrors('device_id');
    }

    public function test_technician_without_labs_sees_only_what_is_assigned_to_them(): void
    {
        $technician = User::factory()->managedBy($this->supervisor)->create();
        $task = Maintenance::factory()->for($this->deviceA)->create(['technician_id' => $technician->id]);
        Fault::factory()->for($this->deviceA)->create();
        $this->actingAs($technician);

        $this->get(route('labs.index'))->assertViewHas('labs', fn ($labs): bool => $labs->isEmpty());
        $this->get(route('devices.index'))->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($this->deviceA));
        $this->get(route('faults.index'))->assertViewHas('faults', fn ($faults): bool => $faults->isEmpty());
        $this->get(route('maintenances.index'))->assertViewHas('maintenances', fn ($maintenances): bool => $maintenances->sole()->is($task));
    }

    #[TestWith(['maintenance'])]
    #[TestWith(['fault'])]
    public function test_technician_sees_a_device_they_have_a_finished_task_on_but_cannot_manage_it(string $task): void
    {
        $technician = User::factory()->managedBy($this->supervisor)->create();
        $sibling = Device::factory()->for($this->labA)->create();
        $task === 'maintenance'
            ? Maintenance::factory()->for($this->deviceA)->completed()->create(['technician_id' => $technician->id])
            : Fault::factory()->for($this->deviceA)->resolved()->assignedTo($technician)->create();
        $this->actingAs($technician);

        foreach (['devices.index', 'lifecycle.index'] as $route) {
            $this->get(route($route))
                ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($this->deviceA))
                ->assertSee('Assigned to you')
                ->assertDontSee(route('devices.edit', $this->deviceA), false);
        }
        $this->get(route('devices.show', $this->deviceA))->assertOk()->assertDontSee(route('labs.show', $this->labA), false);
        $this->get(route('faults.create'))->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($this->deviceA));
        $this->get(route('devices.show', $sibling))->assertForbidden();
        $this->get(route('labs.show', $this->labA))->assertForbidden();
        $this->get(route('devices.edit', $this->deviceA))->assertForbidden();
        $this->delete(route('devices.destroy', $this->deviceA))->assertForbidden();
    }

    public function test_devices_of_assigned_labs_are_not_marked_as_tasks(): void
    {
        Maintenance::factory()->for($this->deviceA)->create(['technician_id' => $this->first->id]);

        $this->actingAs($this->first)->get(route('devices.index'))->assertDontSee('Assigned to you');
    }

    public function test_supervisor_gives_a_technician_their_labs(): void
    {
        $this->actingAs($this->supervisor);

        $this->get(route('users.create'))->assertViewHas('labs', fn ($labs): bool => $labs->count() === 2)->assertSee('name="lab_ids[]"', false);
        $this->post(route('users.store'), $this->payload(['lab_ids' => [$this->labA->id, $this->labB->id]]))->assertSessionHasNoErrors();

        $technician = User::where('email', 'omar@example.com')->sole();
        $this->assertEqualsCanonicalizing([$this->labA->id, $this->labB->id], $technician->assignedLabs->modelKeys());

        $this->put(route('users.update', $technician), $this->payload(['lab_ids' => [$this->labB->id]]))->assertSessionHasNoErrors();
        $this->assertSame([$this->labB->id], $technician->assignedLabs()->pluck('labs.id')->all());

        $this->put(route('users.update', $technician), $this->payload(['lab_ids' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, $technician->assignedLabs()->count());
    }

    public function test_labs_of_another_supervisor_are_rejected(): void
    {
        $foreign = Lab::factory()->for(User::factory()->supervisor(), 'supervisor')->create();

        foreach ([$this->supervisor, User::factory()->admin()->create()] as $actor) {
            $this->actingAs($actor)
                ->put(route('users.update', $this->first), $this->payload(['manager_id' => $this->supervisor->id, 'lab_ids' => [$foreign->id]]))
                ->assertSessionHasErrors('lab_ids.0');
        }

        $this->assertSame([$this->labA->id], $this->first->assignedLabs()->pluck('labs.id')->all());
    }

    public function test_changing_the_manager_drops_the_previous_supervisors_labs(): void
    {
        $other = User::factory()->supervisor()->create();
        $otherLab = Lab::factory()->for($other, 'supervisor')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('users.update', $this->first), $this->payload(['manager_id' => $other->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $this->first->assignedLabs()->count());

        $this->put(route('users.update', $this->first), $this->payload(['manager_id' => $other->id, 'lab_ids' => [$otherLab->id]]))
            ->assertSessionHasNoErrors();
        $this->assertSame([$otherLab->id], $this->first->assignedLabs()->pluck('labs.id')->all());
    }

    public function test_changing_roles_drops_lab_assignments(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('users.update', $this->first), $this->payload(['role' => UserRole::Supervisor->value, 'lab_ids' => [$this->labA->id]]))
            ->assertSessionHasNoErrors();
        $this->put(route('users.update', $this->supervisor), $this->payload(['email' => 'was@example.com', 'role' => UserRole::Technician->value]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('lab_technician', 0);
    }

    public function test_a_lab_handed_to_another_supervisor_is_no_longer_accessible(): void
    {
        $this->labA->update(['supervisor_id' => User::factory()->supervisor()->create()->id]);

        $this->actingAs($this->first)->get(route('devices.show', $this->deviceA))->assertForbidden();
    }

    public function test_supervisor_assigns_and_unassigns_technicians_from_the_lab(): void
    {
        $this->actingAs($this->supervisor);

        $this->get(route('labs.edit', $this->labA))
            ->assertSee('name="technician_ids[]"', false)
            ->assertViewHas('technicians', fn ($technicians): bool => $technicians->count() === 2);
        $this->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'technician_ids' => [$this->second->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$this->second->id], $this->labA->technicians()->pluck('users.id')->all());

        $this->get(route('labs.show', $this->labA))
            ->assertSee($this->second->name)
            ->assertSee(route('users.edit', $this->second), false);
        $this->get(route('labs.index'))->assertViewHas('labs', fn ($labs): bool => $labs->pluck('technicians_count')->all() === [1, 1])
            ->assertSee('href="'.route('users.index').'"', false);

        $this->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'technician_ids' => ''])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->labA->technicians()->count());
    }

    public function test_lab_form_rejects_another_supervisors_technician(): void
    {
        $foreign = User::factory()->managedBy(User::factory()->supervisor()->create())->create();

        foreach ([$this->supervisor, User::factory()->admin()->create()] as $actor) {
            $this->actingAs($actor)
                ->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'technician_ids' => [$foreign->id]])
                ->assertSessionHasErrors('technician_ids.0');
        }

        $this->assertSame([$this->first->id], $this->labA->technicians()->pluck('users.id')->all());
    }

    public function test_technician_cannot_assign_technicians(): void
    {
        $this->actingAs($this->first);

        $this->get(route('labs.show', $this->labA))->assertOk()->assertDontSee(route('labs.edit', $this->labA), false);
        $this->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'technician_ids' => [$this->second->id]])->assertForbidden();

        $this->assertSame([$this->first->id], $this->labA->technicians()->pluck('users.id')->all());
    }

    public function test_admin_changing_a_labs_supervisor_drops_the_old_technicians(): void
    {
        $other = User::factory()->supervisor()->create();
        $theirs = User::factory()->managedBy($other)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'supervisor_id' => $other->id])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->labA->technicians()->count());

        $this->put(route('labs.update', $this->labA), ['name' => 'Lab A', 'supervisor_id' => $other->id, 'technician_ids' => [$theirs->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$theirs->id], $this->labA->technicians()->pluck('users.id')->all());
    }

    public function test_admin_creates_a_lab_with_its_technicians(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('labs.store'), ['name' => 'Lab C', 'supervisor_id' => $this->supervisor->id, 'technician_ids' => [$this->first->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$this->first->id], Lab::where('name', 'Lab C')->sole()->technicians()->pluck('users.id')->all());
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
