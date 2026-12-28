<?php

namespace App\Actions;

use App\Enums\DeviceStatus;
use App\Models\Fault;
use App\Models\User;
use App\Notifications\EventNotifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ReportFault
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Record a new report; a breakdown also flags its device as faulty.
     *
     * @param  array{device_id: int|string, fault_type_id: int|string, description: string, severity: string, report_type?: string, occurred_at?: CarbonInterface|null}  $data
     */
    public function handle(User $reporter, array $data): Fault
    {
        $fault = DB::transaction(function () use ($reporter, $data): Fault {
            $fault = $reporter->reportedFaults()->create([...$data, 'occurred_at' => $data['occurred_at'] ?? now()->startOfMinute()]);

            if ($fault->isBreakdown() && $fault->device->status === DeviceStatus::Working) {
                $fault->device->update(['status' => DeviceStatus::Faulty]);
            }

            return $fault;
        });

        $this->notifier->faultReported($fault, $reporter);

        return $fault;
    }
}
