<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LifecycleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_devices_are_listed_by_retirement_date_with_unknown_dates_last(): void
    {
        $this->travelTo('2027-03-01');
        $unknown = Device::factory()->create(['purchase_date' => null]);
        $later = Device::factory()->create(['purchase_date' => '2026-03-01', 'expected_lifetime_years' => 6]);
        $sooner = Device::factory()->create(['purchase_date' => '2023-03-01', 'expected_lifetime_years' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('lifecycle.index'))
            ->assertOk()
            ->assertViewIs('lifecycle.index')
            ->assertViewHas('devices', fn ($devices): bool => $devices->pluck('id')->all() === [$sooner->id, $later->id, $unknown->id]);

        $this->assertSame(4.0, $sooner->usedLifetimeYears());
        $this->assertNull($unknown->usedLifetimeYears());
    }

    public function test_a_device_past_80_percent_of_its_life_is_highlighted(): void
    {
        Device::factory()->create(['purchase_date' => today()->subYears(9), 'expected_lifetime_years' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('lifecycle.index'))
            ->assertSee('warning-progress', false);
    }
}
