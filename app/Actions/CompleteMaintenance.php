<?php

namespace App\Actions;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompleteMaintenance
{
    /**
     * Mark a maintenance as done and, when it is periodic, schedule the next one.
     *
     * `result` is the outcome of a calibration; `cost` is what the work cost.
     *
     * @return Maintenance|null The next scheduled maintenance, if the completed one recurs.
     */
    public function handle(Maintenance $maintenance, User $completedBy, ?string $notes = null, ?string $result = null, string|float|null $cost = null): ?Maintenance
    {
        return DB::transaction(function () use ($maintenance, $completedBy, $notes, $result, $cost): ?Maintenance {
            $maintenance->update([
                'status' => MaintenanceStatus::Completed,
                'completed_at' => now(),
                'result' => $maintenance->isCalibration() ? $result : null,
                'cost' => $cost,
                'notes' => $notes,
                'technician_id' => $maintenance->technician_id ?? $completedBy->id,
            ]);

            if ($maintenance->interval_days === null) {
                return null;
            }

            return Maintenance::create([
                'device_id' => $maintenance->device_id,
                'technician_id' => $maintenance->technician_id,
                'type' => $maintenance->type,
                'title' => $maintenance->title,
                'description' => $maintenance->description,
                'scheduled_date' => today()->addDays($maintenance->interval_days),
                'interval_days' => $maintenance->interval_days,
            ]);
        });
    }
}
