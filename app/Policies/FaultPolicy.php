<?php

namespace App\Policies;

use App\Enums\FaultStatus;
use App\Models\Fault;
use App\Models\User;

class FaultPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Fault $fault): bool
    {
        return $fault->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Until work starts, supervisors may correct any fault of their labs and
     * reporters their own report.
     */
    public function update(User $user, Fault $fault): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $fault->status === FaultStatus::Pending
            && ($user->isSupervisor() || $fault->reported_by === $user->id)
            && $this->view($user, $fault);
    }

    public function assign(User $user, Fault $fault): bool
    {
        return $user->isAdmin() || ($user->isSupervisor() && $this->view($user, $fault));
    }

    /**
     * Technicians may progress faults assigned to them, and take unassigned ones of their labs.
     */
    public function updateStatus(User $user, Fault $fault): bool
    {
        if ($user->isTechnician()) {
            return $fault->assigned_to === $user->id
                || ($fault->assigned_to === null && $user->canAccessLab($fault->device->lab_id));
        }

        return $this->view($user, $fault);
    }

    public function delete(User $user, Fault $fault): bool
    {
        return $user->isAdmin();
    }
}
