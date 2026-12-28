<?php

namespace Tests\Feature;

use App\Enums\DeviceStatus;
use App\Models\Department;
use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DepartmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_departments_and_deleting_one_keeps_its_labs(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('departments.store'), ['name' => 'Networks'])
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', 'The department was created.');
        $department = Department::sole();
        $lab = Lab::factory()->create(['department_id' => $department->id]);

        $this->put(route('departments.update', $department), ['name' => 'Networking'])->assertSessionHasNoErrors();
        $this->get(route('departments.index'))->assertSee('Networking')->assertSee(route('departments.edit', $department), false);
        $this->delete(route('departments.destroy', $department))->assertRedirect(route('departments.index'));

        $this->assertModelMissing($department);
        $this->assertNull($lab->refresh()->department_id);
    }

    public function test_department_names_are_unique(): void
    {
        Department::factory()->create(['name' => 'Networks']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('departments.store'), ['name' => 'Networks'])
            ->assertSessionHasErrors('name');
    }

    #[TestWith(['supervisor'])]
    #[TestWith(['technician'])]
    public function test_only_admins_reach_departments(string $role): void
    {
        $department = Department::factory()->create();
        $this->actingAs(User::factory()->{$role}()->create());

        $this->get(route('departments.index'))->assertForbidden();
        $this->get(route('departments.create'))->assertForbidden();
        $this->post(route('departments.store'), ['name' => 'X'])->assertForbidden();
        $this->get(route('departments.edit', $department))->assertForbidden();
        $this->put(route('departments.update', $department), ['name' => 'X'])->assertForbidden();
        $this->delete(route('departments.destroy', $department))->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee(route('departments.index'), false);
    }

    public function test_only_the_admin_sets_a_labs_department(): void
    {
        [$first, $second] = Department::factory()->count(2)->create();
        $supervisor = User::factory()->supervisor()->create();
        $lab = Lab::factory()->for($supervisor, 'supervisor')->create(['name' => 'L']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('labs.update', $lab), ['name' => 'L', 'supervisor_id' => $supervisor->id, 'department_id' => $first->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($first->id, $lab->refresh()->department_id);

        $this->actingAs($supervisor);
        $this->get(route('labs.edit', $lab))->assertDontSee('name="department_id"', false);
        $this->put(route('labs.update', $lab), ['name' => 'L', 'department_id' => $second->id])->assertSessionHasNoErrors();
        $this->assertSame($first->id, $lab->refresh()->department_id);
        $this->get(route('labs.show', $lab))->assertSee($first->name);
    }

    public function test_device_filter_and_readiness_cover_only_the_readers_scope(): void
    {
        [$mine, $other] = Department::factory()->count(2)->sequence(['name' => 'Mine'], ['name' => 'Other'])->create();
        $supervisor = User::factory()->supervisor()->create();
        $lab = Lab::factory()->for($supervisor, 'supervisor')->create(['name' => 'Lab mine', 'department_id' => $mine->id]);
        $foreign = Lab::factory()->create(['name' => 'Lab other', 'department_id' => $other->id]);
        $devices = Device::factory()->count(3)->for($lab)->create();
        $devices->first()->update(['status' => DeviceStatus::Faulty]);
        $foreignDevice = Device::factory()->for($foreign)->create();
        $technician = User::factory()->assignedToLabs($lab)->create();

        foreach ([$supervisor, $technician] as $user) {
            $this->actingAs($user->fresh())
                ->get(route('devices.index'))
                ->assertViewHas('departments', fn ($departments): bool => $departments->sole()->is($mine));
            $this->get(route('devices.index', ['department_id' => $other->id]))->assertViewHas('devices', fn ($devices): bool => $devices->isEmpty());
            $this->get(route('reports.index'))
                ->assertViewHas('readinessByDepartment', fn ($rows): bool => $rows->all() === [['name' => 'Mine', 'total' => 3, 'working' => 2, 'faulty' => 1, 'readiness' => 67]])
                ->assertViewHas('readinessByLab', fn ($rows): bool => $rows->pluck('name')->all() === ['Lab mine']);
            $this->get(route('reports.index', ['department_id' => $other->id]))->assertSessionHasErrors('department_id');
        }

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('reports.index'))->assertViewHas('readinessByDepartment', fn ($rows): bool => $rows->pluck('name')->all() === ['Mine', 'Other']);
        $this->get(route('reports.index', ['department_id' => $other->id]))
            ->assertViewHas('devicesByStatus', fn (array $counts): bool => array_sum($counts) === 1);
        $this->get(route('devices.index', ['department_id' => $other->id]))
            ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($foreignDevice));
    }
}
