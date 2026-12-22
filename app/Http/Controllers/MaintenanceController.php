<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Enums\UserRole;
use App\Http\Requests\MaintenanceRequest;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Maintenance::class);

        $filters = $request->only(['status', 'type', 'device_id', 'technician_id', 'overdue']);

        return view('maintenances.index', [
            'maintenances' => Maintenance::with(['device.lab', 'technician'])
                ->filter($filters)
                ->orderBy('scheduled_date')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => MaintenanceStatus::options(),
            'types' => MaintenanceType::options(),
            'technicians' => $this->technicians(),
        ]);
    }

    /**
     * Pass `?device_id=` to preselect the device being scheduled.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Maintenance::class);

        return view('maintenances.create', [
            'selectedDeviceId' => $request->integer('device_id') ?: null,
            ...$this->formOptions(),
        ]);
    }

    public function store(MaintenanceRequest $request): RedirectResponse
    {
        $maintenance = Maintenance::create($request->validated());

        return redirect()->route('maintenances.show', $maintenance)->with('success', __('messages.maintenance.created'));
    }

    public function show(Maintenance $maintenance): View
    {
        Gate::authorize('view', $maintenance);

        return view('maintenances.show', [
            'maintenance' => $maintenance->load(['device.lab', 'technician', 'comments.user']),
        ]);
    }

    public function edit(Maintenance $maintenance): View
    {
        Gate::authorize('update', $maintenance);

        return view('maintenances.edit', ['maintenance' => $maintenance, ...$this->formOptions()]);
    }

    public function update(MaintenanceRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $maintenance->update($request->validated());

        return redirect()->route('maintenances.show', $maintenance)->with('success', __('messages.maintenance.updated'));
    }

    public function destroy(Maintenance $maintenance): RedirectResponse
    {
        Gate::authorize('delete', $maintenance);

        $maintenance->delete();

        return redirect()->route('maintenances.index')->with('success', __('messages.maintenance.deleted'));
    }

    /**
     * @return array{devices: Collection<int, Device>, types: array<string, string>, technicians: Collection<int, User>}
     */
    private function formOptions(): array
    {
        return [
            'devices' => Device::with('lab:id,name')->orderBy('name')->get(['id', 'name', 'serial_number', 'lab_id']),
            'types' => MaintenanceType::options(),
            'technicians' => $this->technicians(),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function technicians(): Collection
    {
        return User::withRole(UserRole::Technician)->orderBy('name')->get(['id', 'name']);
    }
}
