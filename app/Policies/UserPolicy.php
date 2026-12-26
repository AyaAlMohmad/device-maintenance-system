<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Admins manage every account; supervisors only the technicians belonging to them.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $this->manages($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin() || $this->manages($user, $model);
    }

    /**
     * Admins cannot delete their own account, so the system always keeps one.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isNot($model) && $this->update($user, $model);
    }

    /**
     * Whether a new account, or the given one, may be saved with the role.
     *
     * Nobody can be made an admin, and admins cannot change their own role.
     */
    public function assignRole(User $user, UserRole $role, ?User $model = null): bool
    {
        if ($model?->role === $role) {
            return true;
        }

        if ($user->isAdmin()) {
            return $role !== UserRole::Admin && ! $model?->is($user);
        }

        return $user->isSupervisor() && $model === null && $role === UserRole::Technician;
    }

    /**
     * Whether the user may choose which supervisor a technician belongs to.
     */
    public function assignManager(User $user): bool
    {
        return $user->isAdmin();
    }

    private function manages(User $user, User $model): bool
    {
        return $user->isSupervisor() && $model->isTechnician() && $model->manager_id === $user->id;
    }
}
