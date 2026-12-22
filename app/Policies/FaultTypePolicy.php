<?php

namespace App\Policies;

use App\Models\FaultType;
use App\Models\User;

class FaultTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, FaultType $faultType): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, FaultType $faultType): bool
    {
        return $user->isAdmin();
    }
}
