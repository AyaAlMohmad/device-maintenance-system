<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Http\Requests\DeviceRequest;
use App\Models\Department;
use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
use App\Notifications\InventoryNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Device::class);

        $filters = $request->only(['search', 'lab_id', 'department_id', 'status', 'type']);

        return view('devices.index', [
            'devices' => Device::with('lab.department')->withExists(['faults', 'maintenances'])->visibleTo($request->user())->filter($filters)->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'labs' => Lab::visibleTo($request->user())->orderBy('name')->get(['id', 'name']),
            'departments' => Department::visibleTo($request->user())->orderBy('name')->get(['id', 'name']),
            'statuses' => DeviceStatus::options(),
            'types' => DeviceType::options(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Device::class);

        return view('devices.create', $this->formOptions($request->user()));
    }

    public function store(DeviceRequest $request, InventoryNotifier $notifier): RedirectResponse
    {
        $device = Device::create($request->validated());
        $notifier->deviceCreated($device, $request->user());

        return redirect()->route('devices.show', $device)->with('success', __('messages.device.created'));
    }

    public function show(Request $request, Device $device): View
    {
        Gate::authorize('view', $device);

        return view('devices.show', [
            'device' => $device->load(['lab.supervisor', 'lab.department']),
            'faults' => $device->faults()->chaperone('device')->visibleTo($request->user())->with(['faultType', 'reporter', 'technician'])->latest()->latest('id')->get(),
            'maintenances' => $device->maintenances()->chaperone('device')->visibleTo($request->user())->with('technician')->latest('scheduled_date')->get(),
        ]);
    }

    public function edit(Request $request, Device $device): View
    {
        Gate::authorize('update', $device);

        return view('devices.edit', ['device' => $device, ...$this->formOptions($request->user())]);
    }

    public function update(DeviceRequest $request, Device $device, InventoryNotifier $notifier): RedirectResponse
    {
        $previousLabId = $device->lab_id;
        $device->update($request->validated());
        $notifier->deviceUpdated($device, $request->user(), $previousLabId);

        return redirect()->route('devices.show', $device)->with('success', __('messages.device.updated'));
    }

    public function destroy(Request $request, Device $device, InventoryNotifier $notifier): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $device->delete();
        $notifier->deviceDeleted($device, $request->user());

        return redirect()->route('devices.index')->with('success', __('messages.device.deleted'));
    }

    /**
     * Get the select options for the device form, with the labs the user may use.
     *
     * @return array{labs: Collection<int, Lab>, statuses: array<string, string>, types: array<string, string>}
     */
    private function formOptions(User $user): array
    {
        return [
            'labs' => Lab::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => DeviceStatus::options(),
            'types' => DeviceType::options(),
        ];
    }
}
