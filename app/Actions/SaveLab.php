<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Lab;
use App\Models\User;
use App\Notifications\InventoryNotifier;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SaveLab
{
    public function __construct(private InventoryNotifier $notifier) {}

    /**
     * Create or update a lab and keep its assigned technicians to those of its supervisor.
     *
     * @param  array<string, mixed>  $data  The lab attributes, with `technician_ids` to replace the assigned technicians.
     */
    public function handle(User $actor, Lab $lab, array $data): void
    {
        $created = ! $lab->exists;
        $previousSupervisorId = $lab->supervisor_id;
        $previousTechnicianIds = $created ? [] : $lab->technicians()->pluck('users.id')->all();

        DB::transaction(function () use ($lab, $data): void {
            $lab->fill(Arr::except($data, 'technician_ids'))->save();

            $technicianIds = collect(array_key_exists('technician_ids', $data) ? $data['technician_ids'] : $lab->technicians()->pluck('users.id'))
                ->map(fn (int|string $id): int => (int) $id);
            $eligible = $lab->supervisor_id === null
                ? collect()
                : User::withRole(UserRole::Technician)->where('manager_id', $lab->supervisor_id)->pluck('id');

            $lab->technicians()->sync($technicianIds->intersect($eligible)->all());
        });

        $this->notifier->labSaved($lab, $actor, $created, $previousSupervisorId, $previousTechnicianIds);
    }
}
