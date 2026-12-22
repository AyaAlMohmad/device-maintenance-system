<?php

namespace App\Http\Controllers;

use App\Actions\ReportFault;
use App\Enums\DeviceStatus;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreFaultRequest;
use App\Http\Requests\UpdateFaultRequest;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaultController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Fault::class);

        $filters = $request->only(['status', 'severity', 'device_id', 'fault_type_id', 'assigned_to']);

        return view('faults.index', [
            'faults' => Fault::with(['device.lab', 'faultType', 'reporter', 'technician'])
                ->filter($filters)
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => FaultStatus::options(),
            'severities' => FaultSeverity::options(),
            'faultTypes' => FaultType::orderBy('name')->get(['id', 'name']),
            'technicians' => User::withRole(UserRole::Technician)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Pass `?device_id=` to preselect the device being reported.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Fault::class);

        return view('faults.create', [
            'devices' => Device::with('lab:id,name')->orderBy('name')->get(['id', 'name', 'serial_number', 'lab_id']),
            'selectedDeviceId' => $request->integer('device_id') ?: null,
            'faultTypes' => FaultType::orderBy('name')->get(['id', 'name']),
            'severities' => FaultSeverity::options(),
        ]);
    }

    public function store(StoreFaultRequest $request, ReportFault $reportFault): RedirectResponse
    {
        $fault = $reportFault->handle($request->user(), $request->validated());

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.reported'));
    }

    public function show(Fault $fault): View
    {
        Gate::authorize('view', $fault);

        return view('faults.show', [
            'fault' => $fault->load(['device.lab', 'faultType', 'reporter', 'technician', 'comments.user']),
            'statuses' => FaultStatus::options(),
            'technicians' => User::withRole(UserRole::Technician)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Fault $fault): View
    {
        Gate::authorize('update', $fault);

        return view('faults.edit', [
            'fault' => $fault->load('device.lab'),
            'faultTypes' => FaultType::orderBy('name')->get(['id', 'name']),
            'severities' => FaultSeverity::options(),
        ]);
    }

    public function update(UpdateFaultRequest $request, Fault $fault): RedirectResponse
    {
        $fault->update($request->validated());

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.updated'));
    }

    public function destroy(Fault $fault): RedirectResponse
    {
        Gate::authorize('delete', $fault);

        DB::transaction(function () use ($fault): void {
            $fault->delete();

            if ($fault->device->status !== DeviceStatus::OutOfService) {
                $fault->device->refreshStatusFromFaults();
            }
        });

        return redirect()->route('faults.index')->with('success', __('messages.fault.deleted'));
    }
}
