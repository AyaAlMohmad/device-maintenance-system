<?php

namespace App\Actions;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Support\Facades\DB;

class CompleteMaintenance
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Mark a maintenance as done and, when it is periodic, schedule the next one.
     *
     * `result` is the outcome of a calibration and `performedBy` the body that carried
     * it out; `cost` is what the work cost.
     *
     * @return Maintenance|null The next scheduled maintenance, if the completed one recurs.
     */
    public function handle(Maintenance $maintenance, User $actor, ?string $notes = null, ?string $result = null, string|float|null $cost = null, ?string $performedBy = null, ?string $spareParts = null): ?Maintenance
    {
        $next = DB::transaction(function () use ($maintenance, $notes, $result, $cost, $performedBy, $spareParts): ?Maintenance {
            $maintenance->update([
                'status' => MaintenanceStatus::Completed,
                'completed_at' => now(),
                'result' => $maintenance->isCalibration() ? $result : null,
                'performed_by' => $performedBy ?? $maintenance->performed_by,
                'cost' => $cost,
                'notes' => $notes,
                'spare_parts' => $spareParts ?? $maintenance->spare_parts,
            ]);

            if ($maintenance->interval_days === null) {
                return null;
            }

            return Maintenance::create([
                'device_id' => $maintenance->device_id,
                'technician_id' => $maintenance->technician_id,
                'type' => $maintenance->type,
                'category' => $maintenance->category,
                'title' => $maintenance->title,
                'description' => $maintenance->description,
                'scheduled_date' => today()->addDays($maintenance->interval_days),
                'interval_days' => $maintenance->interval_days,
            ]);
        });

        $this->notifier->maintenanceCompleted($maintenance, $actor);

        if ($next !== null) {
            $this->notifier->maintenanceScheduled($next, $actor);
        }

        return $next;
    }
}
