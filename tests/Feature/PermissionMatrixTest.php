<?php

namespace Tests\Feature;

use App\Enums\FaultStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * What each role may do with the records of a lab it can see.
 */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['admin', 'supervisor', 'technician'];

    /**
     * @var array<string, User>
     */
    private array $users;

    private Lab $lab;

    private Device $device;

    private Device $unused;

    private Fault $fault;

    private Maintenance $maintenance;

    private FaultType $faultType;

    protected function setUp(): void
    {
        parent::setUp();

        $supervisor = User::factory()->supervisor()->create();
        $this->users = [
            'admin' => User::factory()->admin()->create(),
            'supervisor' => $supervisor,
        ];
        $this->lab = Lab::factory()->for($supervisor, 'supervisor')->create(['name' => 'Lab A']);
        $this->users['technician'] = User::factory()->assignedToLabs($this->lab)->create();
        $this->device = Device::factory()->for($this->lab)->create();
        $this->unused = Device::factory()->for($this->lab)->create();
        $this->faultType = FaultType::factory()->create();
        $this->fault = Fault::factory()->for($this->device)->for($this->faultType)->create();
        $this->maintenance = Maintenance::factory()->for($this->device)->create(['technician_id' => $this->users['technician']->id]);
    }

    /**
     * The roles allowed to send each request.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function abilities(): iterable
    {
        $all = self::ROLES;
        $managers = ['admin', 'supervisor'];
        $admin = ['admin'];

        $matrix = [
            ['get', 'labs.index', $all],
            ['get', 'labs.show:lab', $all],
            ['get', 'labs.create', $admin],
            ['post', 'labs.store', $admin],
            ['get', 'labs.edit:lab', $managers],
            ['put', 'labs.update:lab', $managers],
            ['delete', 'labs.destroy:lab', $admin],
            ['get', 'devices.index', $all],
            ['get', 'devices.show:device', $all],
            ['get', 'devices.create', $managers],
            ['post', 'devices.store', $managers],
            ['get', 'devices.edit:device', $managers],
            ['put', 'devices.update:device', $managers],
            ['delete', 'devices.destroy:unused', $managers],
            ['delete', 'devices.destroy:device', $admin],
            ['get', 'lifecycle.index', $all],
            ['get', 'faults.index', $all],
            ['get', 'faults.show:fault', $all],
            ['get', 'faults.create', $all],
            ['post', 'faults.store', $all],
            ['get', 'faults.edit:fault', $managers],
            ['put', 'faults.update:fault', $managers],
            ['patch', 'faults.assignment.update:fault', $managers],
            ['patch', 'faults.status.update:fault', $all],
            ['delete', 'faults.destroy:fault', $admin],
            ['get', 'maintenances.index', $all],
            ['get', 'maintenances.show:maintenance', $all],
            ['get', 'maintenances.create', $all],
            ['post', 'maintenances.store', $all],
            ['get', 'maintenances.edit:maintenance', $all],
            ['put', 'maintenances.update:maintenance', $all],
            ['patch', 'maintenances.start:maintenance', $all],
            ['post', 'maintenances.completion.store:maintenance', $all],
            ['delete', 'maintenances.destroy:maintenance', $managers],
            ['get', 'fault-types.index', $all],
            ['get', 'fault-types.create', $admin],
            ['post', 'fault-types.store', $admin],
            ['get', 'fault-types.edit:faultType', $admin],
            ['put', 'fault-types.update:faultType', $admin],
            ['delete', 'fault-types.destroy:faultType', $admin],
            ['get', 'settings.edit', $admin],
            ['put', 'settings.update', $admin],
            ['get', 'users.index', $managers],
            ['get', 'users.create', $managers],
            ['post', 'users.store', $managers],
            ['get', 'users.edit:technician', $managers],
            ['put', 'users.update:technician', $managers],
            ['delete', 'users.destroy:technician', $managers],
            ['get', 'reports.index', $all],
            ['get', 'dashboard', $all],
        ];

        foreach ($matrix as [$method, $route, $allowed]) {
            yield "{$method} {$route}" => [$method, $route, $allowed];
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('abilities')]
    public function test_only_the_permitted_roles_get_through(string $method, string $route, array $allowed): void
    {
        foreach (self::ROLES as $role) {
            $this->beginDatabaseTransaction();
            [$name, $record] = [...explode(':', $route), null];
            $url = route($name, $record === null ? [] : [$record === 'technician' ? $this->users['technician'] : $this->{$record}]);

            $response = $this->actingAs($this->users[$role]->fresh())->{$method}($url);

            if (in_array($role, $allowed, true)) {
                // Empty write requests are stopped by validation, which only the permitted reach.
                $this->assertContains($response->getStatusCode(), [200, 302], "{$role} should be allowed");
            } else {
                $response->assertForbidden();
            }

            $this->app['db']->connection()->rollBack();
        }
    }

    #[TestWith(['admin', ['labs.create', 'labs.edit:lab', 'labs.destroy:lab'], []])]
    #[TestWith(['supervisor', ['labs.edit:lab'], ['labs.create', 'labs.destroy:lab']])]
    #[TestWith(['technician', [], ['labs.create', 'labs.edit:lab', 'labs.destroy:lab']])]
    public function test_lab_pages_offer_only_permitted_actions(string $role, array $shown, array $hidden): void
    {
        $this->actingAs($this->users[$role]);

        $pages = [$this->get(route('labs.index')), $this->get(route('labs.show', $this->lab))];

        $this->assertActions($pages[0], $shown, $hidden);
        $this->assertActions($pages[1], array_diff($shown, ['labs.create']), $hidden);
    }

    public function test_device_pages_offer_only_permitted_actions(): void
    {
        $edit = route('devices.edit', $this->device);
        $deleteUsed = 'action="'.route('devices.destroy', $this->device).'"';
        $deleteUnused = 'action="'.route('devices.destroy', $this->unused).'"';

        $this->actingAs($this->users['admin'])->get(route('devices.index'))
            ->assertSee($edit, false)->assertSee($deleteUsed, false)->assertSee(route('devices.create'), false);

        $this->actingAs($this->users['supervisor'])->get(route('devices.index'))
            ->assertSee($edit, false)->assertSee($deleteUnused, false)->assertDontSee($deleteUsed, false)->assertSee(route('devices.create'), false);
        $this->get(route('devices.show', $this->device))
            ->assertSee($edit, false)->assertDontSee($deleteUsed, false)->assertSee(route('maintenances.create', ['device_id' => $this->device->id]), false);
        $this->get(route('devices.show', $this->unused))->assertSee($deleteUnused, false);

        $this->actingAs($this->users['technician']);
        foreach ([route('devices.index'), route('devices.show', $this->unused), route('labs.show', $this->lab), route('lifecycle.index')] as $url) {
            $this->get($url)
                ->assertDontSee($edit, false)
                ->assertDontSee($deleteUnused, false)
                ->assertDontSee('href="'.route('devices.create').'"', false);
        }
    }

    #[TestWith(['admin', true, true, true])]
    #[TestWith(['supervisor', true, true, false])]
    #[TestWith(['technician', false, false, false])]
    public function test_fault_page_offers_only_permitted_actions(string $role, bool $edits, bool $assigns, bool $deletes): void
    {
        $response = $this->actingAs($this->users[$role])->get(route('faults.show', $this->fault))
            ->assertSee(route('faults.status.update', $this->fault), false);

        $this->assertMarkup($response, route('faults.edit', $this->fault), $edits);
        $this->assertMarkup($response, route('faults.assignment.update', $this->fault), $assigns);
        $this->assertMarkup($response, 'action="'.route('faults.destroy', $this->fault).'"', $deletes);
    }

    #[TestWith(['admin', true])]
    #[TestWith(['supervisor', true])]
    #[TestWith(['technician', false])]
    public function test_maintenance_page_offers_only_permitted_actions(string $role, bool $deletes): void
    {
        $response = $this->actingAs($this->users[$role])->get(route('maintenances.show', $this->maintenance))
            ->assertSee(route('maintenances.edit', $this->maintenance), false)
            ->assertSee(route('maintenances.start', $this->maintenance), false)
            ->assertSee(route('maintenances.completion.store', $this->maintenance), false);

        $this->assertMarkup($response, 'action="'.route('maintenances.destroy', $this->maintenance).'"', $deletes);
    }

    public function test_technician_cannot_reach_work_given_to_a_colleague_or_to_nobody(): void
    {
        $colleague = User::factory()->assignedToLabs($this->lab)->create();
        $this->maintenance->update(['technician_id' => $colleague->id]);
        $this->fault->update(['assigned_to' => $colleague->id]);
        $unassigned = Maintenance::factory()->for($this->device)->create();
        $this->actingAs($this->users['technician']);

        foreach ([$this->maintenance, $unassigned] as $maintenance) {
            $this->get(route('maintenances.show', $maintenance))->assertForbidden();
            $this->patch(route('maintenances.start', $maintenance))->assertForbidden();
            $this->post(route('maintenances.completion.store', $maintenance))->assertForbidden();
        }
        $this->get(route('faults.show', $this->fault))->assertForbidden();
        $this->patch(route('faults.status.update', $this->fault), ['status' => FaultStatus::InProgress->value])->assertForbidden();
    }

    public function test_only_admins_see_management_links(): void
    {
        foreach (['admin' => [true, true], 'supervisor' => [true, false], 'technician' => [false, false]] as $role => [$users, $settings]) {
            $response = $this->actingAs($this->users[$role])->get(route('account.edit'))->assertSee(route('reports.index'), false);

            $this->assertMarkup($response, route('users.index'), $users);
            $this->assertMarkup($response, route('settings.edit'), $settings);
            $this->assertMarkup($this->get(route('fault-types.index')), route('fault-types.create'), $role === 'admin');
        }
    }

    public function test_supervisor_assigns_faults_only_to_their_own_technicians(): void
    {
        $own = $this->users['technician'];
        $others = User::factory()->managedBy(User::factory()->supervisor()->create())->create();
        $this->actingAs($this->users['supervisor']);

        $this->get(route('faults.show', $this->fault))
            ->assertViewHas('technicians', fn ($technicians): bool => $technicians->sole()->is($own));
        $this->patch(route('faults.assignment.update', $this->fault), ['assigned_to' => $others->id])
            ->assertSessionHasErrors('assigned_to');
        $this->patch(route('faults.assignment.update', $this->fault), ['assigned_to' => $own->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($own->id, $this->fault->refresh()->assigned_to);
    }

    public function test_supervisor_gives_maintenance_only_to_their_own_technicians(): void
    {
        $others = User::factory()->managedBy(User::factory()->supervisor()->create())->create();
        $this->actingAs($this->users['supervisor']);

        $this->post(route('maintenances.store'), ['device_id' => $this->device->id, 'technician_id' => $others->id, 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15'])
            ->assertSessionHasErrors('technician_id');

        $this->assertDatabaseCount('maintenances', 1);
    }

    public function test_technician_is_always_the_technician_of_the_maintenance_they_schedule_or_edit(): void
    {
        $technician = $this->users['technician'];
        $colleague = User::factory()->managedBy($this->users['supervisor'])->create();
        $this->actingAs($technician);

        $this->get(route('maintenances.create'))->assertViewHas('technicians', fn ($technicians): bool => $technicians->sole()->is($technician));
        $this->post(route('maintenances.store'), ['device_id' => $this->device->id, 'technician_id' => $colleague->id, 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15'])
            ->assertSessionHasNoErrors();
        $this->put(route('maintenances.update', $this->maintenance), ['device_id' => $this->device->id, 'technician_id' => '', 'title' => 'Renamed', 'scheduled_date' => '2027-01-15'])
            ->assertSessionHasNoErrors();

        $this->assertSame($technician->id, Maintenance::where('title', 'Cleaning')->sole()->technician_id);
        $this->assertSame($technician->id, $this->maintenance->refresh()->technician_id);
    }

    public function test_a_manager_completing_unassigned_work_does_not_become_its_technician(): void
    {
        $this->maintenance->update(['technician_id' => null]);

        $this->actingAs($this->users['supervisor'])
            ->post(route('maintenances.completion.store', $this->maintenance))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->maintenance->refresh()->technician_id);
    }

    public function test_supervisor_edits_their_lab_but_cannot_hand_it_over(): void
    {
        $this->actingAs($this->users['supervisor']);

        $this->get(route('labs.edit', $this->lab))->assertViewHas('supervisors', null)->assertDontSee('name="supervisor_id"', false);
        $this->put(route('labs.update', $this->lab), ['name' => 'Renamed', 'location' => 'Floor 3', 'supervisor_id' => User::factory()->supervisor()->create()->id])
            ->assertSessionHasNoErrors();

        $this->lab->refresh();

        $this->assertSame(['Renamed', 'Floor 3', $this->users['supervisor']->id], [$this->lab->name, $this->lab->location, $this->lab->supervisor_id]);
    }

    /**
     * @param  list<string>  $shown
     * @param  list<string>  $hidden
     */
    private function assertActions(TestResponse $response, array $shown, array $hidden): void
    {
        foreach ([...array_fill_keys($shown, true), ...array_fill_keys($hidden, false)] as $route => $visible) {
            [$name, $record] = [...explode(':', $route), null];
            $url = route($name, $record === null ? [] : [$this->{$record}]);

            $this->assertMarkup($response, $name === 'labs.destroy' ? "action=\"{$url}\"" : "href=\"{$url}\"", $visible);
        }
    }

    private function assertMarkup(TestResponse $response, string $markup, bool $visible): void
    {
        $visible ? $response->assertSee($markup, false) : $response->assertDontSee($markup, false);
    }
}
