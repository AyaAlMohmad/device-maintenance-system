<?php

namespace Tests\Feature;

use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\NotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Supervisor "boss" has lab L, device PC-07 and the technicians "tech" and "mate".
 * Requests send ids as strings, as the HTML forms do.
 */
class EventNotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, User>
     */
    private array $users;

    private Lab $lab;

    private Device $device;

    private Fault $fault;

    private Maintenance $maintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create(['name' => 'admin']);
        $boss = User::factory()->supervisor()->create(['name' => 'boss']);
        $this->lab = Lab::factory()->for($boss, 'supervisor')->create(['name' => 'L']);
        $this->device = Device::factory()->for($this->lab)->create(['name' => 'PC-07']);
        $this->users = [
            'admin' => $admin,
            'boss' => $boss,
            'tech' => User::factory()->assignedToLabs($this->lab)->create(['name' => 'tech']),
            'mate' => User::factory()->assignedToLabs($this->lab)->create(['name' => 'mate']),
            // Nobody below is concerned by the lab.
            'otherBoss' => User::factory()->supervisor()->create(['name' => 'otherBoss']),
            'stranger' => User::factory()->technician()->create(['name' => 'stranger']),
            'suspended' => User::factory()->admin()->inactive()->create(['name' => 'suspended']),
        ];
        $this->fault = Fault::factory()->for($this->device)->for($admin, 'reporter')->create();
        $this->maintenance = Maintenance::factory()->for($this->device)->create(['title' => 'Cleaning', 'scheduled_date' => '2027-01-15', 'technician_id' => $this->users['tech']->id]);
    }

    /**
     * The actor, the request and the message each recipient should get.
     *
     * @return iterable<string, array{string, string, string, array<string, mixed>, array<string, string>}>
     */
    public static function events(): iterable
    {
        $maintenance = ['device_id' => 'device', 'technician_id' => 'tech', 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15'];

        yield 'fault reported' => ['tech', 'post', 'faults.store', ['device_id' => 'device', 'fault_type_id' => 'faultType', 'description' => 'x', 'severity' => FaultSeverity::High->value], [
            'admin' => 'tech reported a fault on PC-07.',
            'boss' => 'tech reported a fault on PC-07.',
        ]];
        yield 'fault assigned' => ['boss', 'patch', 'faults.assignment.update:fault', ['assigned_to' => 'tech'], [
            'tech' => 'boss assigned you a fault on PC-07.',
            'admin' => 'boss assigned the fault on PC-07 to tech.',
        ]];
        yield 'fault status' => ['tech', 'patch', 'faults.status.update:fault', ['status' => FaultStatus::InProgress->value], [
            'admin' => 'tech changed the fault on PC-07 to: In progress.',
            'boss' => 'tech changed the fault on PC-07 to: In progress.',
        ]];
        yield 'fault edited' => ['boss', 'put', 'faults.update:fault', ['fault_type_id' => 'faultType', 'description' => 'New', 'severity' => FaultSeverity::Low->value], [
            'admin' => 'boss edited the fault on PC-07.',
        ]];
        yield 'fault deleted' => ['admin', 'delete', 'faults.destroy:fault', [], [
            'boss' => 'admin deleted the fault on PC-07.',
        ]];
        yield 'maintenance scheduled' => ['boss', 'post', 'maintenances.store', $maintenance, [
            'tech' => 'boss assigned you Preventive maintenance for PC-07 on 2027-01-15.',
            'admin' => 'boss scheduled Preventive maintenance for PC-07 on 2027-01-15.',
        ]];
        yield 'maintenance reassigned' => ['boss', 'put', 'maintenances.update:maintenance', ['technician_id' => 'mate'] + $maintenance, [
            'mate' => 'boss assigned you Preventive maintenance for PC-07 on 2027-01-15.',
            'tech' => 'boss removed you from Preventive maintenance for PC-07.',
            'admin' => 'boss assigned Preventive maintenance for PC-07 to mate.',
        ]];
        yield 'maintenance edited' => ['boss', 'put', 'maintenances.update:maintenance', ['title' => 'Deep cleaning'] + $maintenance, [
            'tech' => 'boss edited Preventive maintenance for PC-07.',
            'admin' => 'boss edited Preventive maintenance for PC-07.',
        ]];
        yield 'maintenance cancelled' => ['boss', 'put', 'maintenances.update:maintenance', ['status' => 'cancelled'] + $maintenance, [
            'tech' => 'boss cancelled Preventive maintenance for PC-07.',
            'admin' => 'boss cancelled Preventive maintenance for PC-07.',
        ]];
        yield 'maintenance started' => ['tech', 'patch', 'maintenances.start:maintenance', [], [
            'admin' => 'tech started Preventive maintenance for PC-07.',
            'boss' => 'tech started Preventive maintenance for PC-07.',
        ]];
        yield 'maintenance completed' => ['tech', 'post', 'maintenances.completion.store:maintenance', [], [
            'admin' => 'tech completed Preventive maintenance for PC-07.',
            'boss' => 'tech completed Preventive maintenance for PC-07.',
        ]];
        yield 'maintenance deleted' => ['admin', 'delete', 'maintenances.destroy:maintenance', [], [
            'tech' => 'admin deleted Preventive maintenance for PC-07.',
            'boss' => 'admin deleted Preventive maintenance for PC-07.',
        ]];
        yield 'fault comment' => ['boss', 'post', 'faults.comments.store:fault', ['body' => 'Hi'], [
            'admin' => 'boss commented on a fault of PC-07.',
        ]];
        yield 'maintenance comment' => ['admin', 'post', 'maintenances.comments.store:maintenance', ['body' => 'Hi'], [
            'tech' => 'admin commented on a maintenance of PC-07.',
            'boss' => 'admin commented on a maintenance of PC-07.',
        ]];
        yield 'device created' => ['admin', 'post', 'devices.store', ['lab_id' => 'lab', 'name' => 'PC-99', 'type' => 'computer', 'serial_number' => 'S-99'], [
            'boss' => 'admin added the device PC-99 to L.',
            'tech' => 'admin added the device PC-99 to L.',
            'mate' => 'admin added the device PC-99 to L.',
        ]];
        yield 'device updated' => ['boss', 'put', 'devices.update:device', ['lab_id' => 'lab', 'name' => 'PC-07b', 'type' => 'computer', 'serial_number' => 'S-07'], [
            'admin' => 'boss updated the device PC-07b.',
            'tech' => 'boss updated the device PC-07b.',
            'mate' => 'boss updated the device PC-07b.',
        ]];
        yield 'device deleted' => ['admin', 'delete', 'devices.destroy:device', [], [
            'boss' => 'admin deleted the device PC-07.',
            'tech' => 'admin deleted the device PC-07.',
            'mate' => 'admin deleted the device PC-07.',
        ]];
        yield 'lab updated' => ['boss', 'put', 'labs.update:lab', ['name' => 'L', 'location' => 'Floor 9', 'technician_ids' => ['tech']], [
            'admin' => 'boss updated the lab L.',
            'tech' => 'boss updated the lab L.',
            'mate' => 'boss removed you from the lab L.',
        ]];
        yield 'lab handed over' => ['admin', 'put', 'labs.update:lab', ['name' => 'L', 'supervisor_id' => 'otherBoss'], [
            'otherBoss' => 'admin assigned the management of L to you.',
            'boss' => 'admin removed you from the management of L.',
            'tech' => 'admin removed you from the lab L.',
            'mate' => 'admin removed you from the lab L.',
        ]];
        yield 'lab created' => ['admin', 'post', 'labs.store', ['name' => 'M', 'supervisor_id' => 'boss', 'technician_ids' => ['tech']], [
            'boss' => 'admin created the lab M.',
            'tech' => 'admin assigned the lab M to you.',
        ]];
        yield 'technician created' => ['boss', 'post', 'users.store', ['name' => 'new', 'email' => 'new@example.com', 'role' => 'technician', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'], [
            'new' => 'boss created your account.',
            'admin' => 'boss created the lab staff account new.',
        ]];
        yield 'technician suspended' => ['boss', 'put', 'users.update:tech', ['name' => 'tech', 'email' => 'tech@example.com', 'role' => 'technician', 'is_active' => '0', 'lab_ids' => ['lab']], [
            'tech' => 'boss suspended your account.',
            'admin' => 'boss updated the lab staff account tech.',
        ]];
        yield 'password reset and labs changed' => ['admin', 'put', 'users.update:tech', ['name' => 'tech', 'email' => 'tech@example.com', 'role' => 'technician', 'manager_id' => 'boss', 'lab_ids' => '', 'password' => 'another-password', 'password_confirmation' => 'another-password'], [
            'tech' => 'admin changed your assigned labs.|admin reset your password.',
            'boss' => 'admin updated the account of your lab staff member tech.',
        ]];
        yield 'technician moved' => ['admin', 'put', 'users.update:tech', ['name' => 'tech', 'email' => 'tech@example.com', 'role' => 'technician', 'manager_id' => 'otherBoss'], [
            'tech' => 'admin linked you to management otherBoss.|admin changed your assigned labs.',
            'boss' => 'admin removed tech from your team.',
            'otherBoss' => 'admin added tech to your team.',
        ]];
        yield 'technician deleted' => ['boss', 'delete', 'users.destroy:tech', [], [
            'admin' => 'boss deleted the lab staff account tech.',
        ]];
        yield 'supervisor promoted away' => ['admin', 'put', 'users.update:boss', ['name' => 'boss', 'email' => 'boss@example.com', 'role' => 'technician'], [
            'boss' => 'admin changed your role to Lab Staff.',
            'tech' => 'admin removed your link to management.',
            'mate' => 'admin removed your link to management.',
        ]];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $expected
     */
    #[DataProvider('events')]
    public function test_the_people_concerned_are_told(string $actor, string $method, string $route, array $payload, array $expected): void
    {
        $faultType = FaultType::factory()->create();
        $this->users['tech']->update(['email' => 'tech@example.com']);
        $this->users['boss']->update(['email' => 'boss@example.com']);
        [$name, $record] = [...explode(':', $route), null];
        $records = ['fault' => $this->fault, 'maintenance' => $this->maintenance, 'device' => $this->device, 'lab' => $this->lab, ...$this->users];
        $ids = ['device' => $this->device->id, 'faultType' => $faultType->id, 'lab' => $this->lab->id, ...array_map(fn (User $user): int => $user->id, $this->users)];
        $asPosted = fn (mixed $value): mixed => isset($ids[$value]) ? (string) $ids[$value] : $value;
        $data = collect($payload)->map(fn (mixed $value, string $key): mixed => match (true) {
            is_array($value) => array_map($asPosted, $value),
            str_ends_with($key, '_id') || str_ends_with($key, '_to') => $asPosted($value),
            default => $value,
        })->all();

        $this->actingAs($this->users[$actor])
            ->{$method}(route($name, $record ? [$records[$record]] : []), $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $names = User::pluck('name', 'id')->all() + collect($this->users)->mapWithKeys(fn (User $user): array => [$user->id => $user->name])->all();
        $received = DB::table('notifications')->get()
            ->groupBy(fn (object $row): string => $names[$row->notifiable_id])
            ->map(fn ($rows): string => $rows->map(fn (object $row): string => NotificationMessage::render(json_decode($row->data, true)))->sort()->implode('|'))
            ->all();
        $expected = array_map(fn (string $messages): string => collect(explode('|', $messages))->sort()->implode('|'), $expected);

        $this->assertEquals($expected, $received);

        foreach (DB::table('notifications')->pluck('data') as $json) {
            $this->assertStringNotContainsString('messages.', NotificationMessage::render(json_decode($json, true)));
            app()->setLocale('ar');
            $this->assertDoesNotMatchRegularExpression('/messages\.|:[a-z]+/', NotificationMessage::render(json_decode($json, true)));
            app()->setLocale('en');
        }
    }

    public function test_an_assignee_is_told_about_work_in_a_lab_outside_their_scope(): void
    {
        $outsider = User::factory()->managedBy($this->users['otherBoss'])->create(['name' => 'outsider']);
        $this->actingAs($this->users['admin']);

        $this->patch(route('faults.assignment.update', $this->fault), ['assigned_to' => (string) $outsider->id]);
        $this->put(route('maintenances.update', $this->maintenance), ['device_id' => (string) $this->device->id, 'technician_id' => (string) $outsider->id, 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15']);

        $this->assertSame(2, $outsider->notifications()->count());
        $this->assertSame(2, $this->users['otherBoss']->notifications()->count());

        $this->actingAs($outsider)->get(route('notifications.index'))
            ->assertSee(route('faults.show', $this->fault), false)
            ->assertSee(route('maintenances.show', $this->maintenance), false);
        $this->get(route('faults.show', $this->fault))->assertOk();
        $this->actingAs($this->users['otherBoss'])->get(route('notifications.index'))
            ->assertSee('Record not available')
            ->assertDontSee(route('faults.show', $this->fault), false);
    }

    public function test_saving_a_form_without_changes_tells_nobody(): void
    {
        $this->actingAs($this->users['boss']);

        $this->patch(route('faults.assignment.update', $this->fault), ['assigned_to' => '']);
        $this->put(route('maintenances.update', $this->maintenance), ['device_id' => (string) $this->device->id, 'technician_id' => (string) $this->users['tech']->id, 'title' => 'Cleaning', 'scheduled_date' => '2027-01-15'])->assertSessionHasNoErrors();
        $this->put(route('labs.update', $this->lab), ['name' => 'L', 'location' => $this->lab->location, 'description' => $this->lab->description, 'technician_ids' => [(string) $this->users['tech']->id, (string) $this->users['mate']->id]]);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_the_page_shows_notifications_in_the_readers_language_and_marks_them_read(): void
    {
        $this->actingAs($this->users['boss'])->patch(route('faults.assignment.update', $this->fault), ['assigned_to' => (string) $this->users['tech']->id]);
        $this->actingAs($this->users['tech']);

        $this->withSession(['locale' => 'ar'])->get(route('notifications.index'))
            ->assertSee('كلّفك boss بإصلاح عطل في الجهاز PC-07.')
            ->assertSee(route('faults.show', $this->fault), false)
            ->assertSee('<span class="count-badge">1</span>', false);
        $this->withSession(['locale' => 'en'])->get(route('notifications.index'))->assertSee('boss assigned you a fault on PC-07.');

        $this->patch(route('notifications.update', $this->users['tech']->notifications()->sole()->id));

        $this->assertSame(0, $this->users['tech']->unreadNotifications()->count());
    }

    public function test_account_notifications_lead_to_a_page_the_reader_may_open(): void
    {
        $this->actingAs($this->users['boss'])->put(route('users.update', $this->users['tech']), ['name' => 'Tech Two', 'email' => 'tech2@example.com', 'role' => 'technician']);

        $this->actingAs($this->users['admin'])->get(route('notifications.index'))->assertSee(route('users.edit', $this->users['tech']), false);
        $this->actingAs($this->users['tech']->fresh())->get(route('notifications.index'))->assertSee(route('account.edit'), false);
    }

    public function test_the_empty_page_explains_what_will_appear(): void
    {
        $this->actingAs($this->users['admin'])->get(route('notifications.index'))->assertSee('No notifications yet.');
    }
}
