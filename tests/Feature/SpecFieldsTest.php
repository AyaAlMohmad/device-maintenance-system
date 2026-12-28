<?php

namespace Tests\Feature;

use App\Enums\DeviceStatus;
use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Enums\MaintenanceType;
use App\Enums\WarrantyStatus;
use App\Models\Department;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\NotificationMessage;
use App\Notifications\WarrantyExpiryReminder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpecFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private Lab $lab;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-03-10 12:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->supervisor = User::factory()->supervisor()->create();
        $this->lab = Lab::factory()->for($this->supervisor, 'supervisor')->create();
        $this->device = Device::factory()->for($this->lab)->create(['purchase_date' => '2024-01-01', 'expected_lifetime_years' => 4]);
    }

    public function test_lifetime_counts_from_the_start_of_service(): void
    {
        $this->actingAs($this->admin)->put(route('devices.update', $this->device), $this->devicePayload([
            'purchase_date' => '2024-01-01',
            'in_service_date' => '2025-03-10',
            'expected_lifetime_years' => 4,
            'warranty_expires_on' => '2027-03-20',
            'warranty_info' => 'Vendor, parts only',
            'location' => 'Bench 3',
        ]))->assertSessionHasNoErrors();

        $this->device->refresh();

        $this->assertSame('2029-03-10', $this->device->retires_on->toDateString());
        $this->assertSame(2.0, $this->device->usedLifetimeYears());
        $this->assertSame(50, $this->device->lifetimeUsedPercentage());
        $this->assertSame(WarrantyStatus::Expiring, $this->device->warrantyStatus());
        $this->get(route('devices.show', $this->device))->assertSee('Bench 3')->assertSee('Vendor, parts only')->assertSee('Expires soon');
        $this->get(route('lifecycle.index'))->assertSee('<td>2025</td>', false);
    }

    public function test_a_device_cannot_enter_service_before_it_was_bought(): void
    {
        $this->actingAs($this->admin)
            ->post(route('devices.store'), $this->devicePayload(['serial_number' => 'NEW', 'purchase_date' => '2025-05-01', 'in_service_date' => '2025-04-01']))
            ->assertSessionHasErrors('in_service_date');
    }

    public function test_warranty_reminders_go_once_to_the_admin_and_lab_supervisor(): void
    {
        $this->device->update(['warranty_expires_on' => '2027-04-09']);
        Device::factory()->for($this->lab)->create(['warranty_expires_on' => '2027-04-10']);
        Device::factory()->for($this->lab)->create(['warranty_expires_on' => '2027-03-09']);
        $outsider = User::factory()->supervisor()->create();

        $this->artisan('app:send-reminders')->assertSuccessful();
        $this->artisan('app:send-reminders')->assertSuccessful();

        foreach ([$this->admin, $this->supervisor] as $user) {
            $reminder = $user->notifications()->where('type', WarrantyExpiryReminder::class)->sole();

            $this->assertSame("The warranty of {$this->device->name} expires on 2027-04-09.", NotificationMessage::render($reminder->data));
        }
        $this->assertSame(0, $outsider->notifications()->count());
    }

    public function test_spare_parts_are_saved_when_scheduling_and_completing(): void
    {
        $this->actingAs($this->admin)->post(route('maintenances.store'), [
            'device_id' => $this->device->id,
            'title' => 'Repair',
            'scheduled_date' => '2027-03-20',
            'spare_parts' => 'Fan',
        ])->assertSessionHasNoErrors();
        $maintenance = Maintenance::sole();
        $this->assertSame('Fan', $maintenance->spare_parts);

        $this->post(route('maintenances.completion.store', $maintenance), ['spare_parts' => 'Fan and PSU'])->assertSessionHasNoErrors();

        $this->assertSame('Fan and PSU', $maintenance->refresh()->spare_parts);
        $this->get(route('maintenances.show', $maintenance))->assertSee('Fan and PSU');
        $this->get(route('devices.show', $this->device))->assertSee('Fan and PSU');
    }

    public function test_occurrence_time_defaults_to_now(): void
    {
        $this->actingAs($this->admin)->post(route('faults.store'), $this->faultPayload())->assertSessionHasNoErrors();

        $this->assertSame('2027-03-10 12:00:00', Fault::sole()->occurred_at->toDateTimeString());
    }

    public function test_occurrence_time_is_read_in_the_institutes_timezone_and_survives_an_unchanged_edit(): void
    {
        $this->actingAs($this->admin)->post(route('faults.store'), $this->faultPayload(['occurred_at' => '2027-03-10T14:30']))->assertSessionHasNoErrors();
        $fault = Fault::sole();
        $this->assertSame('2027-03-10 11:30:00', $fault->occurred_at->toDateTimeString());

        $this->get(route('faults.edit', $fault))->assertSee('value="2027-03-10T14:30"', false);
        $this->put(route('faults.update', $fault), $this->faultPayload(['occurred_at' => '2027-03-10T14:30']))->assertSessionHasNoErrors();
        $this->put(route('faults.update', $fault), $this->faultPayload(['occurred_at' => '']))->assertSessionHasNoErrors();

        $this->assertSame('2027-03-10 11:30:00', $fault->refresh()->occurred_at->toDateTimeString());
        $this->get(route('faults.show', $fault))->assertSee('2027-03-10 14:30');
    }

    public function test_a_fault_cannot_occur_in_the_future(): void
    {
        $this->actingAs($this->admin)
            ->post(route('faults.store'), $this->faultPayload(['occurred_at' => '2027-03-10T15:30']))
            ->assertSessionHasErrors(['occurred_at' => 'The fault cannot have occurred in the future.']);
    }

    #[TestWith([FaultReportType::Breakdown, DeviceStatus::Faulty])]
    #[TestWith([FaultReportType::InspectionNeeded, DeviceStatus::Working])]
    #[TestWith([FaultReportType::ReplacementNeeded, DeviceStatus::Working])]
    public function test_only_a_breakdown_changes_the_device_status(FaultReportType $type, DeviceStatus $expected): void
    {
        $this->actingAs($this->admin)->post(route('faults.store'), $this->faultPayload(['report_type' => $type->value]))->assertSessionHasNoErrors();
        $fault = Fault::sole();

        $this->assertSame($type, $fault->report_type);
        $this->assertSame($expected, $this->device->refresh()->status);

        $this->patch(route('faults.status.update', $fault), ['status' => FaultStatus::Unrepairable->value, 'resolution_notes' => 'x']);

        $this->assertSame($type === FaultReportType::Breakdown ? DeviceStatus::OutOfService : DeviceStatus::Working, $this->device->refresh()->status);
        $this->get(route('faults.index', ['report_type' => $type->value]))->assertViewHas('faults', fn ($faults): bool => $faults->total() === 1);
    }

    public function test_reports_count_open_replacement_requests(): void
    {
        Fault::factory()->for($this->device)->create(['report_type' => FaultReportType::ReplacementNeeded]);
        Fault::factory()->for($this->device)->resolved()->create(['report_type' => FaultReportType::ReplacementNeeded]);
        Fault::factory()->for($this->device)->create();

        $this->actingAs($this->supervisor)->get(route('reports.index'))->assertViewHas('openReplacementReports', 1);
    }

    public function test_corrective_maintenance_is_linked_to_its_fault(): void
    {
        $fault = Fault::factory()->for($this->device)->create();
        $this->actingAs($this->supervisor);

        $this->get(route('faults.show', $fault))->assertSee(e(route('maintenances.create', ['device_id' => $this->device->id, 'fault_id' => $fault->id])), false);
        $this->get(route('maintenances.create', ['device_id' => $this->device->id, 'fault_id' => $fault->id]))
            ->assertSee('name="fault_id" value="'.$fault->id.'"', false);
        $this->post(route('maintenances.store'), [
            'device_ids' => [(string) $this->device->id],
            'fault_id' => (string) $fault->id,
            'type' => MaintenanceType::Corrective->value,
            'title' => 'Repair',
            'scheduled_date' => '2027-03-20',
        ])->assertSessionHasNoErrors();
        $maintenance = Maintenance::sole();

        $this->assertSame($fault->id, $maintenance->fault_id);
        $this->get(route('maintenances.show', $maintenance))->assertSee(route('faults.show', $fault), false);
        $this->get(route('faults.show', $fault))->assertSee(route('maintenances.show', $maintenance), false);

        $this->post(route('maintenances.completion.store', $maintenance))->assertSessionHasNoErrors();
        $this->assertSame(FaultStatus::Pending, $fault->refresh()->status);
    }

    public function test_a_fault_of_another_device_or_outside_the_users_scope_cannot_be_linked(): void
    {
        $sibling = Fault::factory()->for(Device::factory()->for($this->lab))->create();
        $foreign = Fault::factory()->create();
        $payload = ['device_id' => $this->device->id, 'type' => MaintenanceType::Corrective->value, 'title' => 'Repair', 'scheduled_date' => '2027-03-20'];
        $this->actingAs($this->supervisor);

        foreach ([$sibling, $foreign] as $fault) {
            $this->post(route('maintenances.store'), [...$payload, 'fault_id' => $fault->id])->assertSessionHasErrors('fault_id');
        }

        $this->assertDatabaseCount('maintenances', 0);
    }

    #[TestWith(['ar'])]
    #[TestWith(['en'])]
    public function test_the_new_pages_render_without_missing_translations(string $locale): void
    {
        $department = Department::factory()->create();
        $this->lab->update(['department_id' => $department->id]);
        $this->device->update(['warranty_expires_on' => '2027-01-01', 'in_service_date' => '2024-02-01']);
        $fault = Fault::factory()->for($this->device)->create(['report_type' => FaultReportType::InspectionNeeded]);
        $maintenance = Maintenance::factory()->for($this->device)->create(['type' => MaintenanceType::Corrective, 'fault_id' => $fault->id, 'spare_parts' => 'Fan']);
        $this->actingAs($this->admin);
        Model::preventLazyLoading();

        try {
            foreach ([
                route('departments.index'),
                route('departments.create'),
                route('departments.edit', $department),
                route('labs.index'),
                route('labs.show', $this->lab),
                route('labs.edit', $this->lab),
                route('devices.index'),
                route('devices.show', $this->device),
                route('devices.edit', $this->device),
                route('faults.index'),
                route('faults.create'),
                route('faults.show', $fault),
                route('faults.edit', $fault),
                route('maintenances.create', ['device_id' => $this->device->id, 'fault_id' => $fault->id]),
                route('maintenances.show', $maintenance),
                route('maintenances.edit', $maintenance),
                route('reports.index'),
                route('lifecycle.index'),
            ] as $url) {
                $response = $this->withSession(['locale' => $locale])->get($url);

                $this->assertSame(200, $response->getStatusCode(), "{$url}: {$response->exception?->getMessage()}");
                $this->assertDoesNotMatchRegularExpression('/\b(ui|enums|messages|validation)\.[a-z_]+/', $response->getContent(), $url);
            }
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function devicePayload(array $overrides = []): array
    {
        return ['lab_id' => $this->lab->id, 'name' => 'PC-01', 'type' => 'computer', 'serial_number' => 'SN-1', ...$overrides];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function faultPayload(array $overrides = []): array
    {
        return [
            'device_id' => $this->device->id,
            'fault_type_id' => FaultType::factory()->create()->id,
            'description' => 'Does not start',
            'severity' => FaultSeverity::Medium->value,
            ...$overrides,
        ];
    }
}
