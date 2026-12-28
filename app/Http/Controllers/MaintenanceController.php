<?php

namespace App\Http\Controllers;

use App\Actions\ScheduleMaintenance;
use App\Actions\SummarizeCalibrations;
use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Http\Requests\MaintenanceRequest;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\EventNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    /**
     * Calibrations are summarised per device when filtering by that type, and
     * scheduled preventive work is also shown as a timetable.
     */
    public function index(Request $request, SummarizeCalibrations $summarizeCalibrations): View
    {
        Gate::authorize('viewAny', Maintenance::class);

        $filters = $request->only(['status', 'type', 'device_id', 'technician_id', 'overdue']);
        $type = $filters['type'] ?? null;
        $showsCalibrations = $type === MaintenanceType::Calibration->value;
        $showsSchedule = $type === MaintenanceType::Preventive->value
            && ($filters['status'] ?? null) === MaintenanceStatus::Scheduled->value;

        $user = $request->user();
        $calibrations = $showsCalibrations ? $summarizeCalibrations->handle($user, $filters['device_id'] ?? null) : null;

        return view('maintenances.index', [
            'maintenances' => Maintenance::with(['device.lab', 'technician'])
                ->visibleTo($user)
                ->filter($filters)
                ->orderBy('scheduled_date')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => MaintenanceStatus::options(),
            'types' => MaintenanceType::options(),
            'technicians' => User::techniciansVisibleTo($user)->orderBy('name')->get(['id', 'name']),
            'devices' => Device::visibleTo($user)->orderBy('name')->get(['id', 'name', 'serial_number']),
            'stats' => [
                'total' => Maintenance::visibleTo($user)->count(),
                'this_month' => Maintenance::visibleTo($user)->whereYear('scheduled_date', today()->year)->whereMonth('scheduled_date', today()->month)->count(),
                'in_progress' => Maintenance::visibleTo($user)->where('status', MaintenanceStatus::InProgress)->count(),
                'completed' => Maintenance::visibleTo($user)->where('status', MaintenanceStatus::Completed)->count(),
            ],
            'calibrationStats' => $calibrations['counts'] ?? null,
            'calibrationRows' => $calibrations['rows'] ?? null,
            'schedule' => $showsSchedule
                ? Maintenance::with('device.lab')
                    ->visibleTo($user)
                    ->filter($filters)
                    ->orderBy('scheduled_date')
                    ->orderBy('id')
                    ->get()
                    ->groupBy(fn (Maintenance $maintenance): string => implode('|', [
                        $maintenance->scheduled_date->toDateString(),
                        $maintenance->category?->value,
                        $maintenance->title,
                    ]))
                    ->values()
                : null,
        ]);
    }

    /**
     * Pass `?device_id=` to preselect the device being scheduled.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Maintenance::class);

        $options = $this->formOptions($request->user());
        $deviceId = $options['devices']->find($request->integer('device_id'))?->id;

        return view('maintenances.create', [
            'selectedDeviceId' => $deviceId,
            'linkedFault' => $deviceId === null
                ? null
                : Fault::visibleTo($request->user())->where('device_id', $deviceId)->find($request->integer('fault_id')),
            ...$options,
        ]);
    }

    public function store(MaintenanceRequest $request, ScheduleMaintenance $scheduleMaintenance): RedirectResponse
    {
        $maintenances = $scheduleMaintenance->handle($request->user(), $request->validated());

        if ($maintenances->count() === 1) {
            return redirect()->route('maintenances.show', $maintenances->first())->with('success', __('messages.maintenance.created'));
        }

        return redirect()->route('maintenances.index')->with('success', __('messages.maintenance.created_many', ['count' => $maintenances->count()]));
    }

    public function show(Maintenance $maintenance): View
    {
        Gate::authorize('view', $maintenance);

        return view('maintenances.show', [
            'maintenance' => $maintenance->load(['device.lab', 'technician', 'fault.device', 'comments.user']),
        ]);
    }

    public function edit(Request $request, Maintenance $maintenance): View
    {
        Gate::authorize('update', $maintenance);

        return view('maintenances.edit', ['maintenance' => $maintenance, ...$this->formOptions($request->user(), $maintenance)]);
    }

    public function update(MaintenanceRequest $request, Maintenance $maintenance, EventNotifier $notifier): RedirectResponse
    {
        $previousId = $maintenance->technician_id;
        $maintenance->update($request->validated());
        $notifier->maintenanceUpdated($maintenance, $request->user(), $previousId);

        return redirect()->route('maintenances.show', $maintenance)->with('success', __('messages.maintenance.updated'));
    }

    public function destroy(Request $request, Maintenance $maintenance, EventNotifier $notifier): RedirectResponse
    {
        Gate::authorize('delete', $maintenance);

        $maintenance->delete();
        $notifier->maintenanceDeleted($maintenance, $request->user());

        return redirect()->route('maintenances.index')->with('success', __('messages.maintenance.deleted'));
    }

    /**
     * @return array{devices: Collection<int, Device>, types: array<string, string>, categories: array<string, string>, technicians: Collection<int, User>}
     */
    private function formOptions(User $user, ?Maintenance $maintenance = null): array
    {
        return [
            'devices' => Device::with('lab:id,name')->visibleTo($user, $maintenance?->device_id)->orderBy('name')->get(['id', 'name', 'serial_number', 'lab_id']),
            'types' => MaintenanceType::options(),
            'categories' => MaintenanceCategory::options(),
            'technicians' => User::techniciansAssignableBy($user, $maintenance?->technician_id)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
