<?php

namespace App\Actions;

use App\Enums\DeviceStatus;
use App\Models\Device;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SummarizeReadiness
{
    /**
     * Report how many of the given devices are working, per department and per lab.
     *
     * @param  Builder<Device>  $devices  Already limited to what the reader may see.
     * @return array{departments: Collection<int, array<string, mixed>>, labs: Collection<int, array<string, mixed>>}
     */
    public function handle(Builder $devices): array
    {
        $devices = $devices->with('lab.department')->get();

        return [
            'departments' => $this->rows($devices->groupBy(fn (Device $device): string => $device->lab->department?->name ?? '')),
            'labs' => $this->rows($devices->groupBy(fn (Device $device): string => $device->lab->name)),
        ];
    }

    /**
     * @param  Collection<string, Collection<int, Device>>  $groups
     * @return Collection<int, array{name: string, total: int, working: int, faulty: int, readiness: int}>
     */
    private function rows(Collection $groups): Collection
    {
        return $groups->map(function (Collection $devices, string $name): array {
            $working = $devices->where('status', DeviceStatus::Working)->count();

            return [
                'name' => $name,
                'total' => $devices->count(),
                'working' => $working,
                'faulty' => $devices->whereIn('status', [DeviceStatus::Faulty, DeviceStatus::UnderMaintenance])->count(),
                'readiness' => (int) round($working / $devices->count() * 100),
            ];
        })->sortKeys()->values();
    }
}
