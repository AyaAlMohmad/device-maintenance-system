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
        return $device->isVisibleTo($user);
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

    /**
     * Supervisors may not delete a device with faults or maintenances, as deleting it removes them too.
     */
    public function delete(User $user, Device $device): bool
    {
        return $user->isAdmin() || ($this->update($user, $device) && ! $device->hasHistory());
    }
}
