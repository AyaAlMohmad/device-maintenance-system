<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tells users what was done to their account, supervisors about their team, and
 * admins what supervisors do with their technicians.
 */
class AccountNotifier extends Notifier
{
    /**
     * @param  array{role: UserRole, is_active: bool, manager_id: int|null, labs: list<int>}|null  $before  Null for a new account.
     * @param  list<int>  $labs  The labs assigned after saving.
     */
    public function saved(User $user, User $actor, ?array $before, array $labs, bool $passwordReset): void
    {
        if ($before === null) {
            $this->tell($user, $actor, 'account_created');
            $this->about($user, $actor, 'team_added', [$this->managerOf($user->manager_id)]);
            $this->reportToAdmins($user, $actor, 'technician_created');

            return;
        }

        $managerChanged = $before['manager_id'] !== $user->manager_id;
        $events = array_filter([
            $before['is_active'] !== $user->is_active ? ($user->is_active ? 'account_reactivated' : 'account_deactivated') : null,
            $before['role'] !== $user->role ? 'account_role' : null,
            $managerChanged ? ($user->manager_id ? 'account_manager' : 'account_manager_removed') : null,
            $before['labs'] !== $labs ? 'account_labs' : null,
            $passwordReset ? 'account_password' : null,
        ]);

        if ($events === [] && $user->wasChanged(['name', 'username', 'email', 'department'])) {
            $events = ['account_updated'];
        }

        if ($events === []) {
            return;
        }

        foreach ($events as $event) {
            $this->tell($user, $actor, $event, [
                'role' => $user->role->value,
                'manager' => $this->managerOf($user->manager_id)?->name ?? '',
            ]);
        }

        if ($managerChanged) {
            $this->about($user, $actor, 'team_removed', [$this->managerOf($before['manager_id'])]);
            $this->about($user, $actor, 'team_added', [$this->managerOf($user->manager_id)]);
        } else {
            $this->about($user, $actor, 'team_updated', [$this->managerOf($user->manager_id)]);
        }

        $this->reportToAdmins($user, $actor, 'technician_updated');
    }

    public function deleted(User $user, User $actor): void
    {
        if (! $user->isTechnician()) {
            $this->about($user, $actor, 'account_deleted', $this->admins());

            return;
        }

        $this->about($user, $actor, 'technician_deleted', [...$this->admins(), $this->managerOf($user->manager_id)]);
    }

    /**
     * Tell technicians who lost their supervisor.
     *
     * @param  Collection<int, User>  $technicians
     */
    public function released(Collection $technicians, User $actor): void
    {
        $technicians->each(fn (User $technician) => $this->tell($technician, $actor, 'account_manager_removed'));
    }

    private function managerOf(?int $id): ?User
    {
        return $id === null ? null : User::find($id);
    }

    /**
     * Tell the owner of the account, suspended or not: they read it once they can sign in.
     *
     * @param  array<string, string>  $params
     */
    private function tell(User $user, User $actor, string $event, array $params = []): void
    {
        if (! $user->is($actor)) {
            $user->notify(new Activity($event, ['user' => $actor->name, ...$params], $this->url($user), ['user_id' => $user->id]));
        }
    }

    /**
     * Tell others about the account.
     *
     * @param  iterable<User|null>  $recipients
     */
    private function about(User $account, User $actor, string $event, iterable $recipients): void
    {
        $this->deliver($this->without($recipients, [$account]), $actor, $event, ['account' => $account->name], $this->url($account), ['user_id' => $account->id]);
    }

    private function reportToAdmins(User $account, User $actor, string $event): void
    {
        if ($actor->isSupervisor() && $account->isTechnician()) {
            $this->about($account, $actor, $event, $this->admins());
        }
    }

    private function url(User $user): string
    {
        return route('users.edit', $user, false);
    }
}
