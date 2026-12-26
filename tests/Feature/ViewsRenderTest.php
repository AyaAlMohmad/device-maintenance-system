<?php

namespace Tests\Feature;

use App\Enums\CalibrationResult;
use App\Enums\DeviceType;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\CommentAdded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Renders the real templates; the blank fallback view has none of the asserted markup.
 */
class ViewsRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Model::preventLazyLoading();
    }

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);

        parent::tearDown();
    }

    #[TestWith(['ar', 'rtl'])]
    #[TestWith(['en', 'ltr'])]
    public function test_login_page_renders(string $locale, string $direction): void
    {
        $response = $this->withSession(['locale' => $locale])->get(route('login'));

        $response->assertOk()->assertSee('auth-card', false)->assertSee("dir=\"{$direction}\"", false);
        $this->assertNoMissingTranslations($response);
    }

    #[TestWith([UserRole::Admin, 'ar'])]
    #[TestWith([UserRole::Admin, 'en'])]
    #[TestWith([UserRole::Supervisor, 'ar'])]
    #[TestWith([UserRole::Technician, 'ar'])]
    public function test_every_page_available_to_the_role_renders(UserRole $role, string $locale): void
    {
        $records = $this->createRecords();
        $user = $records[$role->value];

        foreach ($this->pagesFor($role, $records) as $url) {
            $response = $this->actingAs($user)->withSession(['locale' => $locale])->get($url);

            $this->assertSame(200, $response->getStatusCode(), "{$url}: {$response->exception?->getMessage()}");
            $response->assertSee('app-shell', false);
            $this->assertNoMissingTranslations($response);
        }
    }

    public function test_device_added_through_the_form_is_stored(): void
    {
        $lab = Lab::factory()->create();
        $admin = User::factory()->admin()->create();
        $form = $this->actingAs($admin)->get(route('devices.create'))->assertOk();
        $payload = [
            'name' => 'PC-01',
            'serial_number' => 'SN-1001',
            'lab_id' => $lab->id,
            'type' => DeviceType::Computer->value,
            'status' => 'working',
            'brand' => 'Dell',
            'model' => 'OptiPlex',
            'purchase_date' => '2025-01-15',
            'expected_lifetime_years' => 6,
            'specifications' => 'i5',
            'notes' => '',
        ];

        foreach (array_keys($payload) as $field) {
            $form->assertSee("name=\"{$field}\"", false);
        }

        $response = $this->post(route('devices.store'), $payload);

        $response->assertRedirect(route('devices.show', Device::sole()));
        $this->assertDatabaseHas('devices', ['serial_number' => 'SN-1001', 'lab_id' => $lab->id]);
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('PC-01')->assertSee('The device was added.');
    }

    public function test_interface_translations_have_the_same_keys_in_both_languages(): void
    {
        foreach (['ui', 'enums', 'messages', 'auth'] as $file) {
            $this->assertEqualsCanonicalizing(
                array_keys(Arr::dot(require lang_path("ar/{$file}.php"))),
                array_keys(Arr::dot(require lang_path("en/{$file}.php"))),
                $file,
            );
        }
    }

    /**
     * Create enough related records to reach the optional sections of every page.
     *
     * @return array<string, mixed>
     */
    private function createRecords(): array
    {
        $admin = User::factory()->admin()->create();
        $supervisor = User::factory()->supervisor()->create();
        $lab = Lab::factory()->for($supervisor, 'supervisor')->create();
        $technician = User::factory()->assignedToLabs($lab)->create();
        $devices = Device::factory()->count(16)->for($lab)->create();
        $device = $devices->first();
        $device->update(['purchase_date' => today()->subYears(6), 'expected_lifetime_years' => 5]);
        $faultType = FaultType::factory()->create();

        $fault = Fault::factory()->for($device)->for($faultType)->for($supervisor, 'reporter')->assignedTo($technician)->create();
        Fault::factory()->for($device)->for($faultType)->for($admin, 'reporter')->resolved()->create();

        $maintenance = Maintenance::factory()->calibration()->recurring()->for($device)->create(['technician_id' => $technician->id]);
        Maintenance::factory()->overdue()->for($device)->create();
        Maintenance::factory()->calibration()->completed()->for($device)->create([
            'result' => CalibrationResult::Passed,
            'cost' => 250,
        ]);

        foreach ([$fault, $maintenance] as $commentable) {
            $comment = $commentable->comments()->create(['user_id' => $technician->id, 'body' => 'Checked']);

            foreach ([$admin, $supervisor, $technician] as $recipient) {
                $recipient->notify(new CommentAdded($comment->load(['user', 'commentable.device'])));
            }
        }

        return [
            UserRole::Admin->value => $admin,
            UserRole::Supervisor->value => $supervisor,
            UserRole::Technician->value => $technician,
            'lab' => $lab,
            'device' => $device,
            'faultType' => $faultType,
            'fault' => $fault,
            'maintenance' => $maintenance,
        ];
    }

    /**
     * @param  array<string, mixed>  $records
     * @return list<string>
     */
    private function pagesFor(UserRole $role, array $records): array
    {
        ['lab' => $lab, 'device' => $device, 'faultType' => $faultType, 'fault' => $fault, 'maintenance' => $maintenance] = $records;

        $pages = [
            route('dashboard'),
            route('labs.index'),
            route('labs.show', $lab),
            route('devices.index', ['search' => 'PC', 'lab_id' => $lab->id]),
            route('devices.show', $device),
            route('fault-types.index'),
            route('faults.index', ['status' => 'pending']),
            route('faults.create', ['device_id' => $device->id]),
            route('faults.show', $fault),
            route('maintenances.index'),
            route('maintenances.index', ['type' => 'calibration', 'overdue' => 1]),
            route('maintenances.show', $maintenance),
            route('maintenances.index', ['type' => 'calibration']),
            route('maintenances.index', ['type' => 'preventive', 'status' => 'scheduled']),
            route('lifecycle.index'),
            route('account.edit'),
            route('notifications.index'),
        ];

        $managesDevices = [route('devices.create'), route('devices.edit', $device), route('reports.index')];
        $managesMaintenance = [route('maintenances.create', ['device_id' => $device->id]), route('maintenances.edit', $maintenance)];

        return [...$pages, ...match ($role) {
            UserRole::Admin => [
                ...$managesDevices,
                ...$managesMaintenance,
                route('labs.create'),
                route('labs.edit', $lab),
                route('fault-types.create'),
                route('fault-types.edit', $faultType),
                route('faults.edit', $fault),
                route('users.index'),
                route('settings.edit'),
                route('users.create'),
                route('users.edit', $records[UserRole::Technician->value]),
                route('users.edit', $records[UserRole::Admin->value]),
            ],
            UserRole::Supervisor => [
                ...$managesDevices,
                route('faults.edit', $fault),
                route('users.index'),
                route('users.create'),
                route('users.edit', $records[UserRole::Technician->value]),
            ],
            UserRole::Technician => $managesMaintenance,
        }];
    }

    private function assertNoMissingTranslations(TestResponse $response): void
    {
        $this->assertDoesNotMatchRegularExpression('/\b(ui|enums|messages|pagination)\.[a-z_]+/', $response->getContent());
    }
}
