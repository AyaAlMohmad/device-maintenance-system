<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $devicesByStatus = Device::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'stats' => [
                'labs' => Lab::count(),
                'devices' => $devicesByStatus->sum(),
                'devices_by_status' => collect(DeviceStatus::cases())
                    ->mapWithKeys(fn (DeviceStatus $status): array => [$status->value => (int) $devicesByStatus->get($status->value, 0)])
                    ->all(),
                'open_faults' => Fault::open()->count(),
                'overdue_maintenances' => Maintenance::overdue()->count(),
                'upcoming_maintenances' => Maintenance::upcoming()->count(),
                'upcoming_calibrations' => Maintenance::upcoming()->where('type', MaintenanceType::Calibration)->count(),
                'devices_nearing_end_of_life' => Device::nearingEndOfLife()->count(),
            ],
            'recentFaults' => Fault::with(['device.lab', 'faultType', 'technician'])->latest()->latest('id')->limit(5)->get(),
            'upcomingMaintenances' => Maintenance::with(['device.lab', 'technician'])->upcoming()->oldest('scheduled_date')->limit(5)->get(),
            'overdueMaintenances' => Maintenance::with(['device.lab', 'technician'])->overdue()->oldest('scheduled_date')->limit(5)->get(),
            'assignedFaults' => $request->user()->assignedFaults()->open()->with(['device.lab', 'faultType'])->latest()->get(),
            'devicesNearingEndOfLife' => Device::nearingEndOfLife()->with('lab')->orderBy('retires_on')->limit(5)->get(),
            'unreadNotificationsCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
