<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Delivery shared by the notifiers: nobody is told about their own action, and
 * suspended users are skipped.
 */
abstract class Notifier
{
    /**
     * @param  iterable<User|null>  $users
     * @param  array<string, string>  $params
     * @param  array<string, int>  $references
     */
    protected function deliver(iterable $users, User $actor, string $event, array $params, string $url, array $references = []): void
    {
        $recipients = collect($users)
            ->filter()
            ->unique('id')
            ->filter(fn (User $user): bool => $user->is_active && ! $user->is($actor))
            ->values();

        Notification::send($recipients, new Activity($event, ['user' => $actor->name, ...$params], $url, $references));
    }

    /**
     * @return Collection<int, User>
     */
    protected function admins(): Collection
    {
        return User::withRole(UserRole::Admin)->get()->toBase();
    }

    /**
     * Drop the users who were already told something more specific.
     *
     * @param  iterable<User|null>  $users
     * @param  iterable<User|null>  $told
     * @return Collection<int, User>
     */
    protected function without(iterable $users, iterable $told): Collection
    {
        $toldIds = collect($told)->filter()->pluck('id');

        return collect($users)->filter()->reject(fn (User $user): bool => $toldIds->contains($user->id));
    }
}
