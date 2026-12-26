<?php

namespace App\Actions;

use App\Enums\DeviceStatus;
use App\Models\Fault;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Support\Facades\DB;

class ReportFault
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Record a new fault and flag its device as faulty.
     *
     * @param  array{device_id: int|string, fault_type_id: int|string, description: string, severity: string}  $data
     */
    public function handle(User $reporter, array $data): Fault
    {
        $fault = DB::transaction(function () use ($reporter, $data): Fault {
            $fault = $reporter->reportedFaults()->create($data);

            if ($fault->device->status === DeviceStatus::Working) {
                $fault->device->update(['status' => DeviceStatus::Faulty]);
            }

            return $fault;
        });

        $this->notifier->faultReported($fault, $reporter);

        return $fault;
    }
}
