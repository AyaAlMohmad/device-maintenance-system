<?php

namespace App\Http\Controllers;

use App\Actions\ReportFault;
use App\Enums\DeviceStatus;
use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use App\Http\Requests\StoreFaultRequest;
use App\Http\Requests\UpdateFaultRequest;
use App\Models\Device;
use App\Models\Fault;
use App\Models\FaultType;
use App\Models\User;
use App\Notifications\EventNotifier;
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

        $filters = $request->only(['status', 'severity', 'device_id', 'fault_type_id', 'assigned_to', 'report_type']);

        return view('faults.index', [
            'faults' => Fault::with(['device.lab', 'faultType', 'reporter', 'technician'])
                ->visibleTo($request->user())
                ->filter($filters)
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => FaultStatus::options(),
            'severities' => FaultSeverity::options(),
            'reportTypes' => FaultReportType::options(),
            'faultTypes' => FaultType::orderBy('name')->get(['id', 'name']),
            'technicians' => User::techniciansVisibleTo($request->user())->orderBy('name')->get(['id', 'name']),
            'devices' => Device::visibleTo($request->user())->orderBy('name')->get(['id', 'name', 'serial_number']),
            'stats' => $this->stats($request->user()),
        ]);
    }

    /**
     * Pass `?device_id=` to preselect the device being reported.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Fault::class);

        $devices = Device::with('lab:id,name')->visibleTo($request->user())->orderBy('name')->get(['id', 'name', 'serial_number', 'lab_id']);

        return view('faults.create', [
            'devices' => $devices,
            'selectedDeviceId' => $devices->find($request->integer('device_id'))?->id,
            'faultTypes' => FaultType::orderBy('name')->get(['id', 'name']),
            'severities' => FaultSeverity::options(),
            'reportTypes' => FaultReportType::options(),
        ]);
    }

    public function store(StoreFaultRequest $request, ReportFault $reportFault): RedirectResponse
    {
        $fault = $reportFault->handle($request->user(), $request->faultData());

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.reported'));
    }

    public function show(Request $request, Fault $fault): View
    {
        Gate::authorize('view', $fault);

        return view('faults.show', [
            'fault' => $fault->load(['device.lab', 'faultType', 'reporter', 'technician', 'comments.user']),
            'maintenances' => $fault->maintenances()->visibleTo($request->user())->with('technician')->latest('scheduled_date')->get(),
            'statuses' => FaultStatus::options(),
            'technicians' => User::techniciansAssignableBy($request->user())->orderBy('name')->get(['id', 'name']),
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

    public function update(UpdateFaultRequest $request, Fault $fault, EventNotifier $notifier): RedirectResponse
    {
        $fault->update($request->faultData());

        if ($fault->wasChanged()) {
            $notifier->faultUpdated($fault, $request->user());
        }

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.updated'));
    }

    public function destroy(Request $request, Fault $fault, EventNotifier $notifier): RedirectResponse
    {
        Gate::authorize('delete', $fault);

        DB::transaction(function () use ($fault): void {
            $fault->delete();

            if ($fault->isBreakdown() && $fault->device->status !== DeviceStatus::OutOfService) {
                $fault->device->refreshStatusFromFaults();
            }
        });

        $notifier->faultDeleted($fault, $request->user());

        return redirect()->route('faults.index')->with('success', __('messages.fault.deleted'));
    }

    /**
     * Count the faults the user may see, in total and per status.
     *
     * @return array<string, int>
     */
    private function stats(User $user): array
    {
        $byStatus = Fault::visibleTo($user)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'total' => (int) $byStatus->sum(),
            ...collect(FaultStatus::cases())
                ->mapWithKeys(fn (FaultStatus $status): array => [$status->value => (int) $byStatus->get($status->value, 0)])
                ->all(),
        ];
    }
}
