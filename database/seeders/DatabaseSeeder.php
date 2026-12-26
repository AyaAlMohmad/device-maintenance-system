<?php

namespace Database\Seeders;

use App\Actions\ReportFault;
use App\Enums\CalibrationResult;
use App\Enums\DeviceType;
use App\Enums\FaultSeverity;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\FaultType;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with one account per role and demo data.
     *
     * Every seeded account uses the password "password".
     */
    public function run(ReportFault $reportFault): void
    {
        $this->call([FaultTypeSeeder::class, SettingSeeder::class]);

        User::factory()->admin()->create(['name' => 'مدير النظام', 'username' => 'admin', 'email' => 'admin@example.com', 'department' => 'الإدارة']);
        $supervisor = User::factory()->supervisor()->create(['name' => 'مشرف المخبر', 'username' => 'supervisor', 'email' => 'supervisor@example.com', 'department' => 'مخبر الشبكات']);
        $technician = User::factory()->managedBy($supervisor)->create(['name' => 'فني الصيانة', 'username' => 'technician', 'email' => 'technician@example.com', 'department' => 'قسم الصيانة']);

        $labs = collect(['مخبر الحاسوب 1', 'مخبر الحاسوب 2', 'مخبر الشبكات'])->map(
            fn (string $name, int $index): Lab => Lab::factory()->create([
                'name' => $name,
                'location' => 'الطابق '.($index + 1),
                'description' => null,
                'supervisor_id' => $supervisor->id,
            ])
        );

        $technician->assignedLabs()->attach($labs->take(2)->pluck('id'));

        $devices = $labs->flatMap(fn (Lab $lab) => Device::factory()->count(8)->for($lab)->create());

        $devices->take(-2)->each(fn (Device $device, int $index) => $device->update([
            'type' => DeviceType::Measurement,
            'name' => 'جهاز قياس '.($index + 1),
        ]));

        $devices->random(4)->each(fn (Device $device) => $reportFault->handle($supervisor, [
            'device_id' => $device->id,
            'fault_type_id' => FaultType::inRandomOrder()->value('id'),
            'description' => 'الجهاز لا يعمل بالشكل المطلوب ويحتاج إلى فحص.',
            'severity' => fake()->randomElement(FaultSeverity::cases())->value,
        ]));

        $devices->random(5)->each(fn (Device $device) => Maintenance::factory()->recurring(90)->for($device)->create([
            'title' => 'صيانة دورية: تنظيف وفحص عام',
            'description' => null,
            'category' => MaintenanceCategory::Cleaning,
            'technician_id' => $technician->id,
            'scheduled_date' => today()->addDays(fake()->numberBetween(-5, 20)),
        ]));

        Maintenance::factory()->inProgress()->for($devices->random())->create([
            'title' => 'استبدال مزود التغذية',
            'description' => null,
            'type' => MaintenanceType::Corrective,
            'technician_id' => $technician->id,
            'scheduled_date' => today(),
        ]);

        $devices->take(2)->each(fn (Device $device, int $index) => $device->update([
            'purchase_date' => today()->subYears(5)->addDays(30 * ($index + 1)),
            'expected_lifetime_years' => 5,
        ]));

        $devices->random(2)->each(fn (Device $device) => Maintenance::factory()->calibration()->recurring(180)->for($device)->create([
            'title' => 'معايرة دورية',
            'description' => null,
            'technician_id' => $technician->id,
            'scheduled_date' => today()->addDays(fake()->numberBetween(1, 30)),
        ]));

        Maintenance::factory()->calibration()->completed()->for($devices->random())->create([
            'title' => 'معايرة دورية',
            'description' => null,
            'technician_id' => $technician->id,
            'scheduled_date' => today()->subDays(20),
            'completed_at' => now()->subDays(20),
            'result' => CalibrationResult::Passed,
            'performed_by' => 'مخبر القياسات',
            'cost' => 1500,
        ]);

        Maintenance::factory()->completed()->for($devices->random())->create([
            'title' => 'صيانة دورية: تنظيف وفحص عام',
            'description' => null,
            'category' => MaintenanceCategory::Inspection,
            'technician_id' => $technician->id,
            'scheduled_date' => today()->subDays(45),
            'completed_at' => now()->subDays(45),
            'cost' => 800,
        ]);
    }
}
