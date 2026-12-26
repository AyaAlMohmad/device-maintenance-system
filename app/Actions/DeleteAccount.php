<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    public function __construct(private AccountNotifier $notifier) {}

    /**
     * Delete the user's own account, keeping at least one admin who can sign in.
     *
     * The database unassigns their faults, maintenances, labs and technicians and
     * removes their comments; notifications have no foreign key.
     *
     * @throws ValidationException
     */
    public function handle(User $user): void
    {
        $released = $user->technicians()->get();

        DB::transaction(function () use ($user): void {
            if ($user->isAdmin() && User::withRole(UserRole::Admin)->where('is_active', true)->whereKeyNot($user->id)->lockForUpdate()->doesntExist()) {
                throw ValidationException::withMessages(['account' => __('messages.account.last_admin')])
                    ->errorBag('deleteAccount');
            }

            $user->notifications()->delete();
            $user->delete();
        });

        $this->notifier->deleted($user, $user);
        $this->notifier->released($released, $user);
    }
}
