<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DeviceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filters_devices_by_status(): void
    {
        $faulty = Device::factory()->withStatus(DeviceStatus::Faulty)->create();
        Device::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('devices.index', ['status' => DeviceStatus::Faulty->value]))
            ->assertOk()
            ->assertViewIs('devices.index')
            ->assertViewHas('devices', fn ($devices): bool => $devices->sole()->is($faulty));
    }

    public function test_index_searches_devices_by_name_or_serial_number(): void
    {
        $byName = Device::factory()->create(['name' => 'Reception PC']);
        $bySerial = Device::factory()->create(['serial_number' => 'RECEPTION-77']);
        Device::factory()->create(['name' => 'Printer', 'serial_number' => 'XYZ-1']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('devices.index', ['search' => 'reception']))
            ->assertViewHas('devices', fn ($devices): bool => $devices->pluck('id')->sort()->values()->all() === [$byName->id, $bySerial->id]);
    }

    public function test_supervisor_adds_a_device_to_their_own_lab(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $lab = Lab::factory()->for($supervisor, 'supervisor')->create();

        $this->actingAs($supervisor)
            ->post(route('devices.store'), $this->payload($lab))
            ->assertRedirect(route('devices.show', Device::sole()))
            ->assertSessionHas('success', 'The device was added.');

        $this->assertDatabaseHas('devices', [
            'lab_id' => $lab->id,
            'serial_number' => 'SN-1001',
            'status' => DeviceStatus::Working->value,
        ]);
    }

    public function test_supervisor_cannot_add_a_device_to_a_lab_they_do_not_supervise(): void
    {
        $lab = Lab::factory()->for(User::factory()->supervisor(), 'supervisor')->create();

        $this->actingAs(User::factory()->supervisor()->create())
            ->post(route('devices.store'), $this->payload($lab))
            ->assertSessionHasErrors(['lab_id' => 'The selected lab id is invalid.']);

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_technician_is_forbidden_from_adding_devices(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->post(route('devices.store'), $this->payload(Lab::factory()->create()))
            ->assertForbidden();
    }

    public function test_store_rejects_a_duplicate_serial_number(): void
    {
        Device::factory()->create(['serial_number' => 'SN-1001']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('devices.store'), $this->payload(Lab::factory()->create()))
            ->assertSessionHasErrors(['serial_number' => 'The serial number has already been taken.']);
    }

    public function test_store_requires_the_core_fields(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('devices.store'), [])
            ->assertSessionHasErrors(['lab_id', 'name', 'type', 'serial_number']);
    }

    #[TestWith([0])]
    #[TestWith([51])]
    #[TestWith(['five'])]
    public function test_store_rejects_an_invalid_expected_lifetime(int|string $years): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('devices.store'), $this->payload(Lab::factory()->create(), ['expected_lifetime_years' => $years]))
            ->assertSessionHasErrors('expected_lifetime_years');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_store_computes_the_retirement_date_from_the_expected_lifetime(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('devices.store'), $this->payload(Lab::factory()->create(), [
                'purchase_date' => '2024-02-10',
                'expected_lifetime_years' => 6,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2030-02-10', Device::sole()->retires_on->toDateString());
    }

    public function test_supervisor_is_forbidden_from_editing_a_device_in_another_lab(): void
    {
        $device = Device::factory()->create();

        $this->actingAs(User::factory()->supervisor()->create())
            ->put(route('devices.update', $device), $this->payload($device->lab))
            ->assertForbidden();
    }

    public function test_admin_updates_a_device_and_its_status(): void
    {
        $device = Device::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('devices.update', $device), $this->payload($device->lab, ['status' => DeviceStatus::OutOfService->value]))
            ->assertRedirect(route('devices.show', $device));

        $device->refresh();

        $this->assertSame('SN-1001', $device->serial_number);
        $this->assertSame(DeviceStatus::OutOfService, $device->status);
    }

    public function test_supervisor_deletes_only_devices_without_history(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $lab = Lab::factory()->for($supervisor, 'supervisor')->create();
        $unused = Device::factory()->for($lab)->create();
        $used = Device::factory()->for($lab)->create();
        Maintenance::factory()->for($used)->create();

        $this->actingAs($supervisor)->delete(route('devices.destroy', $used))->assertForbidden();
        $this->delete(route('devices.destroy', $unused))->assertRedirect(route('devices.index'));

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_admin_deletes_a_device(): void
    {
        $device = Device::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('devices.destroy', $device))
            ->assertRedirect(route('devices.index'));

        $this->assertModelMissing($device);
    }

    public function test_admin_adds_a_measurement_device(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('devices.store'), $this->payload(Lab::factory()->create(), ['type' => DeviceType::Measurement->value]))
            ->assertSessionHasNoErrors();

        $this->assertSame(DeviceType::Measurement, Device::sole()->type);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Lab $lab, array $overrides = []): array
    {
        return [
            'lab_id' => $lab->id,
            'name' => 'PC-01',
            'type' => DeviceType::Computer->value,
            'serial_number' => 'SN-1001',
            ...$overrides,
        ];
    }
}
