<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Http\Requests\DeviceRequest;
use App\Models\Device;
use App\Models\Lab;
use App\Models\User;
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

        $filters = $request->only(['search', 'lab_id', 'status', 'type']);

        return view('devices.index', [
            'devices' => Device::with('lab')->filter($filters)->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'labs' => Lab::orderBy('name')->get(['id', 'name']),
            'statuses' => DeviceStatus::options(),
            'types' => DeviceType::options(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Device::class);

        return view('devices.create', $this->formOptions($request->user()));
    }

    public function store(DeviceRequest $request): RedirectResponse
    {
        $device = Device::create($request->validated());

        return redirect()->route('devices.show', $device)->with('success', __('messages.device.created'));
    }

    public function show(Device $device): View
    {
        Gate::authorize('view', $device);

        return view('devices.show', [
            'device' => $device->load('lab.supervisor'),
            'faults' => $device->faults()->with(['faultType', 'reporter', 'technician'])->latest()->latest('id')->get(),
            'maintenances' => $device->maintenances()->with('technician')->latest('scheduled_date')->get(),
        ]);
    }

    public function edit(Request $request, Device $device): View
    {
        Gate::authorize('update', $device);

        return view('devices.edit', ['device' => $device, ...$this->formOptions($request->user())]);
    }

    public function update(DeviceRequest $request, Device $device): RedirectResponse
    {
        $device->update($request->validated());

        return redirect()->route('devices.show', $device)->with('success', __('messages.device.updated'));
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $device->delete();

        return redirect()->route('devices.index')->with('success', __('messages.device.deleted'));
    }

    /**
     * Get the select options for the device form; supervisors only see their own labs.
     *
     * @return array{labs: Collection<int, Lab>, statuses: array<string, string>, types: array<string, string>}
     */
    private function formOptions(User $user): array
    {
        return [
            'labs' => Lab::query()
                ->when($user->isSupervisor(), fn ($query) => $query->whereBelongsTo($user, 'supervisor'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => DeviceStatus::options(),
            'types' => DeviceType::options(),
        ];
    }
}
