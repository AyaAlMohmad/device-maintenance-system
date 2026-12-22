<?php

namespace Tests\Feature\Models;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_retirement_date_follows_purchase_date_and_expected_lifetime(): void
    {
        $device = Device::factory()->create(['purchase_date' => '2022-03-15', 'expected_lifetime_years' => 5]);

        $this->assertSame('2027-03-15', $device->refresh()->retires_on->toDateString());

        $device->update(['expected_lifetime_years' => 7]);
        $this->assertSame('2029-03-15', $device->refresh()->retires_on->toDateString());

        $device->update(['purchase_date' => null]);
        $this->assertNull($device->refresh()->retires_on);
        $this->assertNull($device->remainingLifetimeDays());
        $this->assertNull($device->lifetimeUsedPercentage());
        $this->assertFalse($device->needsReplacement());
    }

    public function test_remaining_lifetime_goes_negative_after_retirement(): void
    {
        $this->travelTo('2027-03-20');
        $device = Device::factory()->create(['purchase_date' => '2022-03-15', 'expected_lifetime_years' => 5]);

        $this->assertSame(-5, $device->remainingLifetimeDays());
        $this->assertSame(100, $device->lifetimeUsedPercentage());
        $this->assertTrue($device->needsReplacement());
    }

    public function test_nearing_end_of_life_includes_expired_devices_and_those_within_the_window(): void
    {
        $this->travelTo('2027-01-01');
        $expired = Device::factory()->create(['purchase_date' => '2021-01-01', 'expected_lifetime_years' => 5]);
        $onBoundary = Device::factory()->create(['purchase_date' => '2022-04-01', 'expected_lifetime_years' => 5]);
        Device::factory()->create(['purchase_date' => '2022-04-02', 'expected_lifetime_years' => 5]);
        Device::factory()->create(['expected_lifetime_years' => null]);

        $this->assertEqualsCanonicalizing([$expired->id, $onBoundary->id], Device::nearingEndOfLife()->pluck('id')->all());
        $this->assertSame(90, $onBoundary->remainingLifetimeDays());
    }
}
