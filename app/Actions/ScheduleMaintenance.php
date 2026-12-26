<?php

namespace App\Actions;

use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleMaintenance
{
    public function __construct(private EventNotifier $notifier) {}

    /**
     * Schedule the same maintenance for every chosen device.
     *
     * @param  array<string, mixed>  $data  The maintenance attributes, with `device_ids` or a single `device_id`.
     * @return Collection<int, Maintenance>
     */
    public function handle(User $actor, array $data): Collection
    {
        $deviceIds = $data['device_ids'] ?? [$data['device_id']];
        $attributes = Arr::except($data, ['device_id', 'device_ids']);

        $maintenances = DB::transaction(fn (): Collection => collect($deviceIds)->map(
            fn (int|string $deviceId): Maintenance => Maintenance::create([...$attributes, 'device_id' => $deviceId])
        ));

        $maintenances->each(fn (Maintenance $maintenance) => $this->notifier->maintenanceScheduled($maintenance, $actor));

        return $maintenances;
    }
}
