<?php

namespace App\Notifications;

use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tells admins, lab supervisors and assigned technicians about changes to labs and devices.
 */
class InventoryNotifier extends Notifier
{
    /**
     * @param  list<int>  $previousTechnicianIds
     */
    public function labSaved(Lab $lab, User $actor, bool $created, ?int $previousSupervisorId, array $previousTechnicianIds): void
    {
        $technicianIds = $lab->technicians()->pluck('users.id')->all();
        $added = $this->users(array_diff($technicianIds, $previousTechnicianIds));
        $removed = $this->users(array_diff($previousTechnicianIds, $technicianIds));
        $supervisorChanged = ! $created && $previousSupervisorId !== $lab->supervisor_id;

        if (! $created && ! $lab->wasChanged() && $added->isEmpty() && $removed->isEmpty()) {
            return;
        }

        $newSupervisor = $supervisorChanged ? $this->users([$lab->supervisor_id]) : collect();
        $oldSupervisor = $supervisorChanged ? $this->users([$previousSupervisorId]) : collect();

        $this->aboutLab($lab, $actor, 'lab_technician_added', $added);
        $this->aboutLab($lab, $actor, 'lab_technician_removed', $removed);
        $this->aboutLab($lab, $actor, 'lab_supervisor_assigned', $newSupervisor);
        $this->aboutLab($lab, $actor, 'lab_supervisor_removed', $oldSupervisor);
        $this->aboutLab($lab, $actor, $created ? 'lab_created' : 'lab_updated', $this->without(
            [...$this->admins(), ...$this->users([$lab->supervisor_id, ...$technicianIds])],
            [...$added, ...$removed, ...$newSupervisor, ...$oldSupervisor],
        ));
    }

    /**
     * @param  list<int>  $technicianIds  Those assigned before the lab was deleted.
     */
    public function labDeleted(Lab $lab, User $actor, array $technicianIds): void
    {
        $this->aboutLab($lab, $actor, 'lab_deleted', [...$this->admins(), ...$this->users([$lab->supervisor_id, ...$technicianIds])]);
    }

    public function deviceCreated(Device $device, User $actor): void
    {
        $this->aboutDevice($device, $actor, 'device_created', [$device->lab_id]);
    }

    public function deviceUpdated(Device $device, User $actor, int $previousLabId): void
    {
        if ($device->wasChanged()) {
            $this->aboutDevice($device, $actor, 'device_updated', [$device->lab_id, $previousLabId]);
        }
    }

    public function deviceDeleted(Device $device, User $actor): void
    {
        $this->aboutDevice($device, $actor, 'device_deleted', [$device->lab_id]);
    }

    /**
     * @param  iterable<User|null>  $users
     */
    private function aboutLab(Lab $lab, User $actor, string $event, iterable $users): void
    {
        $this->deliver($users, $actor, $event, ['lab' => $lab->name], route('labs.show', $lab, false), ['lab_id' => $lab->id]);
    }

    /**
     * @param  list<int>  $labIds
     */
    private function aboutDevice(Device $device, User $actor, string $event, array $labIds): void
    {
        $labs = Lab::with(['supervisor', 'technicians'])->whereKey($labIds)->get();
        $people = $labs->flatMap(fn (Lab $lab): array => [
            $lab->supervisor,
            ...$lab->technicians->where('manager_id', $lab->supervisor_id),
        ]);

        $this->deliver(
            [...$this->admins(), ...$people],
            $actor,
            $event,
            ['device' => $device->name, 'lab' => $labs->firstWhere('id', $device->lab_id)?->name ?? ''],
            route('devices.show', $device, false),
            ['device_id' => $device->id],
        );
    }

    /**
     * @param  array<int|null>  $ids
     * @return Collection<int, User>
     */
    private function users(array $ids): Collection
    {
        return User::whereKey(array_filter($ids))->get()->toBase();
    }
}
