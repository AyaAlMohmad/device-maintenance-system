<?php

namespace App\Policies;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\User;

class MaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Maintenance $maintenance): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isTechnician();
    }

    public function update(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin() || $user->isTechnician();
    }

    public function complete(User $user, Maintenance $maintenance): bool
    {
        return $this->update($user, $maintenance) && $maintenance->status === MaintenanceStatus::Scheduled;
    }

    public function viewReports(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function delete(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin();
    }
}
