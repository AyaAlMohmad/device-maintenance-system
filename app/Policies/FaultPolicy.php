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
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Reporters may correct their own report until someone starts working on it.
     */
    public function update(User $user, Fault $fault): bool
    {
        return $user->isAdmin()
            || ($fault->reported_by === $user->id && $fault->status === FaultStatus::Pending);
    }

    public function assign(User $user, Fault $fault): bool
    {
        return $user->isAdmin();
    }

    /**
     * Technicians may progress faults that are unassigned or assigned to them.
     */
    public function updateStatus(User $user, Fault $fault): bool
    {
        return $user->isAdmin()
            || ($user->isTechnician() && in_array($fault->assigned_to, [null, $user->id], true));
    }

    public function delete(User $user, Fault $fault): bool
    {
        return $user->isAdmin();
    }
}
