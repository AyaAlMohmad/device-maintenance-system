<?php

namespace App\Notifications;

use App\Enums\MaintenanceStatus;
use App\Models\Comment;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the people concerned what happens to faults and maintenances.
 *
 * Concerned are the admins, the lab's supervisor, the technician doing the work
 * (now and before) with their supervisor, and the reporter while they can see it.
 */
class EventNotifier extends Notifier
{
    /**
     * Keep the active users who may see the record, once each.
     *
     * @param  iterable<User|null>  $users
     * @return Collection<int, User>
     */
    public static function eligible(iterable $users, Model $record): Collection
    {
        return collect($users)
            ->filter()
            ->unique('id')
            ->filter(fn (User $user): bool => $user->is_active && $user->can('view', $record))
            ->values();
    }

    public function faultReported(Fault $fault, User $actor): void
    {
        $fault->loadMissing('device.lab.supervisor');

        $event = $fault->isBreakdown() ? 'fault_reported' : "fault_reported_{$fault->report_type->value}";

        $this->announce($fault, $actor, $event, [...$this->admins(), $fault->device->lab->supervisor]);
    }

    public function faultAssigned(Fault $fault, User $actor, ?int $previousId): void
    {
        $technician = $this->user($fault->assigned_to);
        $previous = $this->user($previousId);

        $this->announce($fault, $actor, 'fault_assigned', [$technician]);
        $this->announce($fault, $actor, 'fault_unassigned_you', $this->without([$previous], [$technician]));
        $this->announce(
            $fault,
            $actor,
            $technician ? 'fault_assigned_other' : 'fault_unassigned',
            $this->without($this->concerned($fault, $previousId), [$technician, $previous]),
            ['technician' => $technician?->name ?? ''],
        );
    }

    public function faultStatusChanged(Fault $fault, User $actor): void
    {
        $this->announce($fault, $actor, 'fault_status', $this->concerned($fault), ['status' => $fault->status->value]);
    }

    public function faultUpdated(Fault $fault, User $actor): void
    {
        $this->announce($fault, $actor, 'fault_updated', $this->concerned($fault));
    }

    public function faultDeleted(Fault $fault, User $actor): void
    {
        $this->announce($fault, $actor, 'fault_deleted', $this->concerned($fault));
    }

    public function maintenanceScheduled(Maintenance $maintenance, User $actor): void
    {
        $technician = $this->user($maintenance->technician_id);

        $this->announce($maintenance, $actor, 'maintenance_assigned', [$technician]);
        $this->announce($maintenance, $actor, 'maintenance_scheduled', $this->without($this->concerned($maintenance), [$technician]));
    }

    /**
     * Report a saved edit as a cancellation, a change of technician or a plain update.
     */
    public function maintenanceUpdated(Maintenance $maintenance, User $actor, ?int $previousId): void
    {
        if (! $maintenance->wasChanged()) {
            return;
        }

        $concerned = $this->concerned($maintenance, $previousId);

        if ($maintenance->wasChanged('status') && $maintenance->status === MaintenanceStatus::Cancelled) {
            $this->announce($maintenance, $actor, 'maintenance_cancelled', $concerned);

            return;
        }

        if (! $maintenance->wasChanged('technician_id')) {
            $this->announce($maintenance, $actor, 'maintenance_updated', $concerned);

            return;
        }

        $technician = $this->user($maintenance->technician_id);
        $previous = $this->user($previousId);

        $this->announce($maintenance, $actor, 'maintenance_assigned', [$technician]);
        $this->announce($maintenance, $actor, 'maintenance_unassigned_you', [$previous]);
        $this->announce(
            $maintenance,
            $actor,
            $technician ? 'maintenance_reassigned' : 'maintenance_unassigned',
            $this->without($concerned, [$technician, $previous]),
            ['technician' => $technician?->name ?? ''],
        );
    }

    public function maintenanceStarted(Maintenance $maintenance, User $actor): void
    {
        $this->announce($maintenance, $actor, 'maintenance_started', $this->concerned($maintenance));
    }

    public function maintenanceCompleted(Maintenance $maintenance, User $actor): void
    {
        $this->announce($maintenance, $actor, 'maintenance_completed', $this->concerned($maintenance));
    }

    public function maintenanceDeleted(Maintenance $maintenance, User $actor): void
    {
        $this->announce($maintenance, $actor, 'maintenance_deleted', $this->concerned($maintenance));
    }

    public function commented(Comment $comment, Fault|Maintenance $record, User $actor): void
    {
        $recipients = $this->concerned($record)
            ->filter()
            ->unique('id')
            ->filter(fn (User $user): bool => $user->is_active && ! $user->is($actor));

        Notification::send($recipients, new CommentAdded($comment->load(['user', 'commentable.device'])));
    }

    /**
     * Everyone concerned by the record. The reporter is left out once they can no
     * longer see it; technicians and their supervisors are always concerned.
     *
     * @return Collection<int, User|null>
     */
    private function concerned(Fault|Maintenance $record, ?int $previousId = null): Collection
    {
        $record->loadMissing('device.lab.supervisor');

        $technicianId = $record instanceof Fault ? $record->assigned_to : $record->technician_id;
        $technicians = User::with('manager')->whereKey(array_filter([$technicianId, $previousId]))->get();
        $reporter = $record instanceof Fault ? $this->user($record->reported_by) : null;

        return collect([
            ...$this->admins(),
            $record->device->lab->supervisor,
            ...$technicians,
            ...$technicians->map(fn (User $technician): ?User => $technician->manager),
            $reporter?->can('view', $record) ? $reporter : null,
        ]);
    }

    private function user(?int $id): ?User
    {
        return $id === null ? null : User::find($id);
    }

    /**
     * @param  iterable<User|null>  $users
     * @param  array<string, string>  $params
     */
    private function announce(Fault|Maintenance $record, User $actor, string $event, iterable $users, array $params = []): void
    {
        $record->loadMissing('device');
        $isFault = $record instanceof Fault;

        if (! $isFault) {
            $params = [...$params, 'type' => $record->type->value, 'date' => $record->scheduled_date->toDateString()];
        }

        $this->deliver(
            $users,
            $actor,
            $event,
            ['device' => $record->device->name, ...$params],
            route($isFault ? 'faults.show' : 'maintenances.show', $record, false),
            [$isFault ? 'fault_id' : 'maintenance_id' => $record->id],
        );
    }
}
