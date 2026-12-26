<?php

namespace App\Actions;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\EventNotifier;

class StartMaintenance
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Mark the work as under way.
     */
    public function handle(Maintenance $maintenance, User $actor): void
    {
        $maintenance->update(['status' => MaintenanceStatus::InProgress]);

        $this->notifier->maintenanceStarted($maintenance, $actor);
    }
}
