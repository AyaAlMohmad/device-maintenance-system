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
        return $maintenance->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Maintenance $maintenance): bool
    {
        return $this->view($user, $maintenance);
    }

    public function start(User $user, Maintenance $maintenance): bool
    {
        return $maintenance->status === MaintenanceStatus::Scheduled && $this->update($user, $maintenance);
    }

    public function complete(User $user, Maintenance $maintenance): bool
    {
        return $maintenance->status->isOpen() && $this->update($user, $maintenance);
    }

    /**
     * Whether the user may give the work to someone else; technicians only take it on themselves.
     */
    public function chooseTechnician(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    /**
     * Reports only cover the labs the user may see.
     */
    public function viewReports(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin() || ($user->isSupervisor() && $this->view($user, $maintenance));
    }
}
