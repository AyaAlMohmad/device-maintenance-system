<?php

namespace Tests\Feature;

use App\Enums\CalibrationResult;
use App\Enums\DeviceStatus;
use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Comment;
use App\Models\Department;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-28 12:00:00');
        $this->seed();
    }

    public function test_it_creates_the_demo_institute(): void
    {
        $this->assertSame(3, Department::count());
        $this->assertSame(4, Lab::count());
        $this->assertSame(14, Device::count());
        $this->assertSame(5, User::count());

        foreach (User::all() as $user) {
            $this->assertTrue(Hash::check('password', $user->password), $user->email);
        }

        $switch = Device::where('serial_number', 'NET-002')->sole();
        $this->assertSame('2024-11-28', $switch->purchase_date->toDateString());
        $this->assertSame('2024-12-28', $switch->in_service_date->toDateString());
        $this->assertSame('2027-11-28', $switch->warranty_expires_on->toDateString());
        $this->assertSame('ضمان المورّد - TP-Link', $switch->warranty_info);
    }

    public function test_every_status_and_kind_is_represented(): void
    {
        $faults = Fault::all();
        $maintenances = Maintenance::all();

        foreach ([FaultStatus::cases(), FaultSeverity::cases(), FaultReportType::cases()] as $index => $cases) {
            $column = ['status', 'severity', 'report_type'][$index];
            $this->assertEqualsCanonicalizing($cases, $faults->pluck($column)->unique()->values()->all(), $column);
        }
        foreach ([MaintenanceStatus::cases(), MaintenanceType::cases(), MaintenanceCategory::cases(), CalibrationResult::cases()] as $index => $cases) {
            $column = ['status', 'type', 'category', 'result'][$index];
            $this->assertEqualsCanonicalizing($cases, $maintenances->pluck($column)->filter()->unique()->values()->all(), $column);
        }

        $this->assertSame(9, $faults->count());
        $this->assertNotNull($maintenances->firstWhere('fault_id', '!=', null));
        $this->assertTrue($maintenances->contains(fn (Maintenance $maintenance): bool => $maintenance->isOverdue() && $maintenance->isCalibration()));
        $this->assertSame(3, Comment::count());
        $this->assertGreaterThan(0, DB::table('notifications')->count());
    }

    public function test_device_statuses_follow_the_breakdown_reports(): void
    {
        $expected = [
            'NET-001' => DeviceStatus::Faulty,
            'PC-101' => DeviceStatus::UnderMaintenance,
            'PRN-301' => DeviceStatus::Faulty,
            'MSR-402' => DeviceStatus::UnderMaintenance,
            'LT-301' => DeviceStatus::OutOfService,
        ];

        foreach (Device::all() as $device) {
            $this->assertSame($expected[$device->serial_number] ?? DeviceStatus::Working, $device->status, $device->serial_number);
        }
    }

    public function test_each_account_sees_its_own_part(): void
    {
        foreach (['supervisor@example.com' => ['مخبر الشبكات', 'مخبر البرمجة'], 'management2@example.com' => ['مخبر الصيانة', 'مخبر القياس والمعايرة']] as $email => $labs) {
            $this->assertEqualsCanonicalizing($labs, Lab::visibleTo(User::where('email', $email)->sole())->pluck('name')->all());
        }
        $this->assertSame(8, Device::visibleTo(User::where('email', 'technician@example.com')->sole())->count());
        $this->assertSame(6, Device::visibleTo(User::where('email', 'technician2@example.com')->sole())->count());

        foreach (User::all() as $user) {
            foreach (['dashboard', 'reports.index', 'faults.index', 'maintenances.index', 'notifications.index'] as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
        }
    }
}
