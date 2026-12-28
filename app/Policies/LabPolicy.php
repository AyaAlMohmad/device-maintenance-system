<?php

namespace App\Policies;

use App\Models\Lab;
use App\Models\User;

class LabPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lab $lab): bool
    {
        return $user->canAccessLab($lab->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Lab $lab): bool
    {
        return $user->isAdmin() || ($user->isSupervisor() && $lab->supervisor_id === $user->id);
    }

    /**
     * Whether the user may choose which supervisor looks after a lab.
     */
    public function assignSupervisor(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether the user may choose which department a lab belongs to.
     */
    public function assignDepartment(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Lab $lab): bool
    {
        return $user->isAdmin();
    }
}
