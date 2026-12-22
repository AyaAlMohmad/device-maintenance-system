<?php

namespace App\Actions;

use App\Enums\DeviceStatus;
use App\Enums\FaultStatus;
use App\Models\Fault;
use Illuminate\Support\Facades\DB;

class UpdateFaultStatus
{
    /**
     * Move a fault to a new status and bring its device's status in line.
     */
    public function handle(Fault $fault, FaultStatus $status, ?string $resolutionNotes = null): Fault
    {
        return DB::transaction(function () use ($fault, $status, $resolutionNotes): Fault {
            $fault->update([
                'status' => $status,
                'resolution_notes' => $resolutionNotes ?? $fault->resolution_notes,
                'resolved_at' => $status->isOpen() ? null : now(),
            ]);

            if ($status === FaultStatus::Unrepairable) {
                $fault->device->update(['status' => DeviceStatus::OutOfService]);
            } else {
                $fault->device->refreshStatusFromFaults();
            }

            return $fault;
        });
    }
}
