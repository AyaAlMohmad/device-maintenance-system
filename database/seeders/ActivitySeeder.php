<?php

namespace Database\Seeders;

use App\Actions\CompleteMaintenance;
use App\Actions\ReportFault;
use App\Actions\ScheduleMaintenance;
use App\Actions\StartMaintenance;
use App\Actions\UpdateFaultStatus;
use App\Enums\CalibrationResult;
use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Faults, maintenance, calibrations and comments, recorded through the same actions
 * the application uses so that device statuses and notifications match.
 */
class ActivitySeeder extends Seeder
{
    /**
     * @var Collection<string, User>
     */
    private Collection $users;

    public function __construct(
        private ReportFault $reportFault,
        private UpdateFaultStatus $updateFaultStatus,
        private ScheduleMaintenance $scheduleMaintenance,
        private StartMaintenance $startMaintenance,
        private CompleteMaintenance $completeMaintenance,
        private EventNotifier $notifier,
    ) {}

    public function run(): void
    {
        $this->users = User::all()->keyBy('username');

        $faults = $this->faults();
        $this->maintenances($faults);
    }

    /**
     * @return array<string, Fault> By the serial number of the device.
     */
    private function faults(): array
    {
        $breakdown = FaultReportType::Breakdown;
        $inspection = FaultReportType::InspectionNeeded;
        $replacement = FaultReportType::ReplacementNeeded;

        return [
            'NET-001' => $this->fault('NET-001', 'مشكلة في الشبكة', 'الراوتر لا يوزّع العناوين على أجهزة المخبر.', $breakdown, FaultSeverity::High, 'technician', 1),
            'PC-101' => $this->fault('PC-101', 'عطل في التغذية الكهربائية', 'الحاسوب ينطفئ فجأة أثناء العمل.', $breakdown, FaultSeverity::Critical, 'supervisor', 3, 'technician', FaultStatus::InProgress),
            'PC-201' => $this->fault('PC-201', 'عطل في الذاكرة', 'تظهر شاشة زرقاء بشكل متكرر.', $breakdown, FaultSeverity::Medium, 'technician', 12, 'technician', FaultStatus::Resolved, 'تم استبدال شريحة الذاكرة وفحص الجهاز.'),
            'PC-202' => $this->fault('PC-202', 'مشكلة في نظام التشغيل', 'الإقلاع بطيء جداً ويحتاج إلى فحص.', $inspection, FaultSeverity::Low, 'supervisor', 2),
            'LT-301' => $this->fault('LT-301', 'عطل في الشاشة', 'الشاشة مكسورة واللوحة الأم متضررة.', $breakdown, FaultSeverity::High, 'management2', 20, 'technician2', FaultStatus::Unrepairable, 'كلفة الإصلاح تتجاوز قيمة الجهاز.'),
            'LT-302' => $this->fault('LT-302', 'أخرى', 'البطارية والمعالج لم يعودا يلبيان متطلبات التدريب.', $replacement, FaultSeverity::Medium, 'technician2', 6),
            'PRN-301' => $this->fault('PRN-301', 'أخرى', 'الطابعة تسحب أكثر من ورقة.', $breakdown, FaultSeverity::Low, 'technician2', 4, 'technician2'),
            'MSR-402' => $this->fault('MSR-402', 'عطل في التغذية الكهربائية', 'خرج المولد غير مستقر.', $breakdown, FaultSeverity::Medium, 'management2', 5, 'technician2', FaultStatus::InProgress),
            'MSR-403' => $this->fault('MSR-403', 'أخرى', 'قراءة الجهد تحتاج إلى تحقق.', $inspection, FaultSeverity::Low, 'admin', 15, 'technician2', FaultStatus::Resolved, 'تم الفحص والقراءات ضمن الحدود المقبولة.'),
        ];
    }

    private function fault(string $serial, string $faultType, string $description, FaultReportType $reportType, FaultSeverity $severity, string $reporter, int $daysAgo, ?string $assignee = null, FaultStatus $status = FaultStatus::Pending, ?string $resolution = null): Fault
    {
        $device = $this->device($serial);
        $fault = $this->reportFault->handle($this->users[$reporter], [
            'device_id' => $device->id,
            'fault_type_id' => FaultType::where('name', $faultType)->sole()->id,
            'description' => $description,
            'report_type' => $reportType->value,
            'severity' => $severity->value,
            'occurred_at' => now()->subDays($daysAgo)->startOfMinute(),
        ]);

        if ($assignee !== null) {
            $manager = $this->managementOf($device);
            $fault->update(['assigned_to' => $this->users[$assignee]->id]);
            $this->notifier->faultAssigned($fault, $manager, null);
        }

        if ($status !== FaultStatus::Pending) {
            $this->updateFaultStatus->handle($fault, $this->users[$assignee], $status, $resolution);
        }

        return $fault;
    }

    /**
     * @param  array<string, Fault>  $faults
     */
    private function maintenances(array $faults): void
    {
        $this->schedule('NET-002', 'supervisor', 'technician', 'تنظيف دوري للسويتش', 5, category: MaintenanceCategory::Cleaning, extra: ['interval_days' => 90]);
        $this->schedule('PC-201', 'supervisor', 'technician', 'فحص دوري للحاسوب', -4, category: MaintenanceCategory::Inspection);
        $this->schedule('LT-302', 'management2', null, 'تنظيف وفحص اللابتوب', 10, category: MaintenanceCategory::Cleaning);

        $repair = $this->schedule('PC-101', 'supervisor', 'technician', 'استبدال مزود التغذية', 0, MaintenanceType::Corrective, extra: ['fault_id' => $faults['PC-101']->id, 'spare_parts' => 'مزود تغذية 450 واط']);
        $this->startMaintenance->handle($repair, $this->users['technician']);

        $memory = $this->schedule('PC-201', 'supervisor', 'technician', 'استبدال الذاكرة', -10, MaintenanceType::Corrective, extra: ['fault_id' => $faults['PC-201']->id]);
        $this->complete($memory, 'technician', 10, cost: 120000, spareParts: 'ذاكرة DDR4 سعة 8 غيغابايت', notes: 'تم الاستبدال والاختبار.');

        $printer = $this->schedule('PRN-201', 'supervisor', 'technician', 'اختبار أداء الطابعة', -30, category: MaintenanceCategory::PerformanceTest);
        $this->complete($printer, 'technician', 30, cost: 25000, spareParts: 'أسطوانة حبر', notes: 'جودة الطباعة جيدة.');

        $cancelled = $this->schedule('PRJ-201', 'supervisor', 'technician', 'تنظيف مرشح جهاز العرض', 7, category: MaintenanceCategory::Cleaning);
        $cancelled->update(['status' => MaintenanceStatus::Cancelled]);
        $this->notifier->maintenanceUpdated($cancelled, $this->users['supervisor'], $cancelled->technician_id);

        // Periodic calibrations schedule the next one when completed: in a year and in 20 days.
        $scope = $this->schedule('MSR-401', 'management2', 'technician2', 'معايرة راسم الإشارة', -15, MaintenanceType::Calibration, extra: ['interval_days' => 365]);
        $this->complete($scope, 'technician2', 15, CalibrationResult::Passed, 150000, 'مخبر القياسات الوطني');

        $generator = $this->schedule('MSR-402', 'management2', 'technician2', 'معايرة مولد الإشارة', -40, MaintenanceType::Calibration, extra: ['interval_days' => 20]);
        $this->complete($generator, 'technician2', 40, CalibrationResult::Adjusted, 90000, 'مخبر القياسات الوطني', notes: 'تم ضبط تردد الخرج.');

        $meter = $this->schedule('MSR-403', 'management2', 'technician2', 'معايرة المقياس الرقمي', -60, MaintenanceType::Calibration);
        $this->complete($meter, 'technician2', 60, CalibrationResult::Failed, 50000, 'شركة خدمات القياس');
        $this->schedule('MSR-403', 'management2', 'technician2', 'إعادة معايرة المقياس الرقمي', -10, MaintenanceType::Calibration);

        $this->comment($faults['PC-101'], 'technician', 'تم تحديد العطل في مزود التغذية، وبدأ الاستبدال.');
        $this->comment($faults['PC-101'], 'supervisor', 'أرجو إنهاء العمل قبل بدء جلسات المخبر.');
        $this->comment($repair, 'supervisor', 'قطعة الغيار متوفرة في المستودع.');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function schedule(string $serial, string $actor, ?string $technician, string $title, int $days, MaintenanceType $type = MaintenanceType::Preventive, ?MaintenanceCategory $category = null, array $extra = []): Maintenance
    {
        return $this->scheduleMaintenance->handle($this->users[$actor], [
            'device_id' => $this->device($serial)->id,
            'technician_id' => $technician === null ? null : $this->users[$technician]->id,
            'type' => $type,
            'category' => $category,
            'title' => $title,
            'scheduled_date' => today()->addDays($days),
            ...$extra,
        ])->sole();
    }

    private function complete(Maintenance $maintenance, string $technician, int $daysAgo, ?CalibrationResult $result = null, ?int $cost = null, ?string $performedBy = null, ?string $spareParts = null, ?string $notes = null): void
    {
        $this->completeMaintenance->handle($maintenance, $this->users[$technician], $notes, $result?->value, $cost, $performedBy, $spareParts);

        $maintenance->update(['completed_at' => now()->subDays($daysAgo)]);
    }

    private function comment(Fault|Maintenance $record, string $author, string $body): void
    {
        $comment = $record->comments()->create(['user_id' => $this->users[$author]->id, 'body' => $body]);

        $this->notifier->commented($comment, $record, $this->users[$author]);
    }

    private function device(string $serial): Device
    {
        return Device::where('serial_number', $serial)->sole();
    }

    private function managementOf(Device $device): User
    {
        return $device->lab->supervisor;
    }
}
