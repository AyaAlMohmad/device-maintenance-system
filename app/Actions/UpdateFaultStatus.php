<?php

namespace App\Actions;

use App\Enums\DeviceStatus;
use App\Enums\FaultStatus;
use App\Models\Fault;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Support\Facades\DB;

class UpdateFaultStatus
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Move a fault to a new status and bring its device's status in line.
     */
    public function handle(Fault $fault, User $actor, FaultStatus $status, ?string $resolutionNotes = null): Fault
    {
        $statusChanged = $fault->status !== $status;
        $previousId = $fault->getOriginal('assigned_to');

        DB::transaction(function () use ($fault, $status, $resolutionNotes): void {
            $fault->update([
                'status' => $status,
                'resolution_notes' => $resolutionNotes ?? $fault->resolution_notes,
                'resolved_at' => $status->isOpen() ? null : now(),
            ]);

            // Inspection and replacement requests never change the device's status.
            if (! $fault->isBreakdown()) {
                return;
            }

            if ($status === FaultStatus::Unrepairable) {
                $fault->device->update(['status' => DeviceStatus::OutOfService]);
            } else {
                $fault->device->refreshStatusFromFaults();
            }
        });

        match (true) {
            $statusChanged => $this->notifier->faultStatusChanged($fault, $actor),
            $fault->assigned_to !== $previousId => $this->notifier->faultAssigned($fault, $actor, $previousId),
            $fault->wasChanged('resolution_notes') => $this->notifier->faultUpdated($fault, $actor),
            default => null,
        };

        return $fault;
    }
}
