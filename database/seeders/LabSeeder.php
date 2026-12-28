<?php

namespace Database\Seeders;

use App\Enums\DeviceType;
use App\Models\Department;
use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Database\Seeder;

class LabSeeder extends Seeder
{
    /**
     * Name, location, department and the emails of its management and lab staff accounts.
     */
    private const LABS = [
        ['مخبر الشبكات', 'الطابق الأول - غرفة 101', 'قسم الشبكات', 'supervisor@example.com', 'technician@example.com'],
        ['مخبر البرمجة', 'الطابق الأول - غرفة 102', 'قسم البرمجيات', 'supervisor@example.com', 'technician@example.com'],
        ['مخبر الصيانة', 'الطابق الثاني - غرفة 201', 'قسم الصيانة', 'management2@example.com', 'technician2@example.com'],
        ['مخبر القياس والمعايرة', 'الطابق الثاني - غرفة 202', 'قسم الصيانة', 'management2@example.com', 'technician2@example.com'],
    ];

    /**
     * Lab, name, type, brand, model, serial number, location in the lab and expected lifetime.
     */
    private const DEVICES = [
        ['مخبر الشبكات', 'راوتر سيسكو', DeviceType::Network, 'Cisco', 'ISR 4331', 'NET-001', 'طاولة 1', 6],
        ['مخبر الشبكات', 'سويتش 24 منفذ', DeviceType::Network, 'TP-Link', 'TL-SG1024', 'NET-002', 'خزانة الشبكة', 8],
        ['مخبر الشبكات', 'حاسوب مكتبي 1', DeviceType::Computer, 'Dell', 'OptiPlex 7090', 'PC-101', 'طاولة 2', 5],
        ['مخبر الشبكات', 'حاسوب مكتبي 2', DeviceType::Computer, 'Dell', 'OptiPlex 7090', 'PC-102', 'طاولة 3', 5],
        ['مخبر البرمجة', 'حاسوب مكتبي 1', DeviceType::Computer, 'HP', 'ProDesk 400', 'PC-201', 'صف أمامي 1', 5],
        ['مخبر البرمجة', 'حاسوب مكتبي 2', DeviceType::Computer, 'HP', 'ProDesk 400', 'PC-202', 'صف أمامي 2', 5],
        ['مخبر البرمجة', 'جهاز عرض', DeviceType::Projector, 'Epson', 'EB-X49', 'PRJ-201', 'السقف', 6],
        ['مخبر البرمجة', 'طابعة ليزر', DeviceType::Printer, 'Canon', 'LBP6030', 'PRN-201', 'طاولة المدرّس', 5],
        ['مخبر الصيانة', 'لابتوب تدريب 1', DeviceType::Laptop, 'Lenovo', 'ThinkPad E14', 'LT-301', 'خزانة 1', 4],
        ['مخبر الصيانة', 'لابتوب تدريب 2', DeviceType::Laptop, 'Lenovo', 'ThinkPad E14', 'LT-302', 'خزانة 1', 4],
        ['مخبر الصيانة', 'طابعة حبر', DeviceType::Printer, 'Epson', 'L3250', 'PRN-301', 'طاولة 4', 4],
        ['مخبر القياس والمعايرة', 'راسم إشارة', DeviceType::Measurement, 'Rigol', 'DS1054Z', 'MSR-401', 'طاولة القياس 1', 10],
        ['مخبر القياس والمعايرة', 'مولد إشارة', DeviceType::Measurement, 'Siglent', 'SDG1032X', 'MSR-402', 'طاولة القياس 1', 10],
        ['مخبر القياس والمعايرة', 'مقياس متعدد رقمي', DeviceType::Measurement, 'Fluke', '87V', 'MSR-403', 'طاولة القياس 2', 8],
    ];

    /**
     * Create the labs, give each its lab staff, and fill them with devices.
     */
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $departments = Department::pluck('id', 'name');
        $labs = [];

        foreach (self::LABS as [$name, $location, $department, $management, $staff]) {
            $labs[$name] = Lab::create([
                'name' => $name,
                'location' => $location,
                'department_id' => $departments[$department],
                'supervisor_id' => $users[$management]->id,
            ]);
            $labs[$name]->technicians()->attach($users[$staff]->id);
        }

        foreach (self::DEVICES as $index => [$lab, $name, $type, $brand, $model, $serial, $location, $lifetime]) {
            $purchased = today()->subYears($index % 4 + 1)->subMonthsNoOverflow($index);

            Device::create([
                'lab_id' => $labs[$lab]->id,
                'name' => $name,
                'type' => $type,
                'brand' => $brand,
                'model' => $model,
                'serial_number' => $serial,
                'location' => $location,
                'expected_lifetime_years' => $lifetime,
                'purchase_date' => $purchased,
                'in_service_date' => $purchased->copy()->addMonthNoOverflow(),
                'warranty_expires_on' => $purchased->copy()->addYears($index % 3 === 0 ? 1 : 3),
                'warranty_info' => "ضمان المورّد - {$brand}",
            ]);
        }
    }
}
