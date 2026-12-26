<?php

namespace App\Actions;

use App\Enums\CalibrationValidity;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SummarizeCalibrations
{
    /**
     * A calibration due within this many days is reported as due soon.
     */
    private const DUE_SOON_DAYS = 30;

    /**
     * Describe the calibration state of every device the user may see that has calibrations.
     *
     * The next date is that of the earliest unfinished calibration, which
     * completing a periodic calibration schedules.
     *
     * @return array{
     *     counts: array{required: int, valid: int, due_soon: int, overdue: int},
     *     rows: Collection<int, array{device: Device, last: Maintenance|null, next: Maintenance|null, validity: CalibrationValidity}>
     * }
     */
    public function handle(User $user, int|string|null $deviceId = null): array
    {
        $calibrations = fn (Builder $query): Builder => $query
            ->visibleTo($user)
            ->where('type', MaintenanceType::Calibration)
            ->where('status', '!=', MaintenanceStatus::Cancelled);

        $rows = Device::visibleTo($user)
            ->whereHas('maintenances', $calibrations)
            ->with(['lab', 'maintenances' => fn ($query) => $calibrations($query->getQuery())->orderBy('scheduled_date')])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(function (Device $device): array {
                $last = $device->maintenances->where('status', MaintenanceStatus::Completed)->sortByDesc('completed_at')->first();
                $next = $device->maintenances->first(fn (Maintenance $maintenance): bool => $maintenance->status->isOpen());

                return ['device' => $device, 'last' => $last, 'next' => $next, 'validity' => $this->validity($next)];
            });

        return [
            'counts' => [
                'required' => $rows->count(),
                'valid' => $rows->where('validity', CalibrationValidity::Valid)->count(),
                'due_soon' => $rows->where('validity', CalibrationValidity::DueSoon)->count(),
                'overdue' => $rows->where('validity', CalibrationValidity::Overdue)->count(),
            ],
            'rows' => $deviceId ? $rows->filter(fn (array $row): bool => $row['device']->id === (int) $deviceId)->values() : $rows,
        ];
    }

    private function validity(?Maintenance $next): CalibrationValidity
    {
        return match (true) {
            $next === null => CalibrationValidity::Unscheduled,
            $next->scheduled_date->lt(today()) => CalibrationValidity::Overdue,
            $next->scheduled_date->lte(today()->addDays(self::DUE_SOON_DAYS)) => CalibrationValidity::DueSoon,
            default => CalibrationValidity::Valid,
        };
    }
}
