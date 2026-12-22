<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Device $device): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    /**
     * Supervisors may only edit devices in the labs they supervise.
     */
    public function update(User $user, Device $device): bool
    {
        return $user->isAdmin() || ($user->isSupervisor() && $device->lab->supervisor_id === $user->id);
    }

    public function delete(User $user, Device $device): bool
    {
        return $user->isAdmin();
    }
}
