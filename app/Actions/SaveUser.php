<?php

namespace App\Actions;

use App\Models\Lab;
use App\Models\User;
use App\Notifications\AccountNotifier;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveUser
{
    public function __construct(private AccountNotifier $notifier) {}

    /**
     * Create or update an account and keep the lab assignments consistent with it.
     *
     * Only technicians have assigned labs, and only labs of their supervisor.
     * Someone who stops being a supervisor releases their technicians.
     *
     * @param  array<string, mixed>  $data  The account attributes, with `lab_ids` to replace the assigned labs.
     */
    public function handle(User $actor, User $user, array $data): void
    {
        $before = $user->exists ? [
            'role' => $user->role,
            'is_active' => $user->is_active,
            'manager_id' => $user->manager_id,
            'labs' => $this->labIds($user),
        ] : null;
        $released = collect();

        DB::transaction(function () use ($user, $data, &$released): void {
            $user->fill(Arr::except($data, 'lab_ids'))->save();

            $labIds = collect(array_key_exists('lab_ids', $data) ? $data['lab_ids'] : $user->assignedLabs()->pluck('labs.id'))
                ->map(fn (int|string $id): int => (int) $id);
            $allowed = $user->isTechnician() && $user->manager_id !== null
                ? Lab::where('supervisor_id', $user->manager_id)->pluck('id')
                : collect();

            $user->assignedLabs()->sync($labIds->intersect($allowed)->all());

            if (! $user->isSupervisor()) {
                $released = $user->technicians()->get();
                DB::table('lab_technician')->whereIn('user_id', $user->technicians()->select('id'))->delete();
                $user->technicians()->update(['manager_id' => null]);
            }
        });

        $this->notifier->saved($user, $actor, $before, $this->labIds($user), $before !== null && isset($data['password']));
        $this->notifier->released($released, $actor);
    }

    /**
     * @return list<int>
     */
    private function labIds(User $user): array
    {
        return $user->assignedLabs()->orderBy('labs.id')->pluck('labs.id')->all();
    }
}
