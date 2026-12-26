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
        $user = $request->user();
        $devices = fn () => Device::visibleTo($user);
        $faults = fn () => Fault::visibleTo($user);
        $maintenances = fn () => Maintenance::visibleTo($user);

        $devicesByStatus = $devices()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'stats' => [
                'labs' => Lab::visibleTo($user)->count(),
                'devices' => $devicesByStatus->sum(),
                'devices_by_status' => collect(DeviceStatus::cases())
                    ->mapWithKeys(fn (DeviceStatus $status): array => [$status->value => (int) $devicesByStatus->get($status->value, 0)])
                    ->all(),
                'open_faults' => $faults()->open()->count(),
                'overdue_maintenances' => $maintenances()->overdue()->count(),
                'upcoming_maintenances' => $maintenances()->upcoming()->count(),
                'upcoming_calibrations' => $maintenances()->upcoming()->where('type', MaintenanceType::Calibration)->count(),
                'devices_nearing_end_of_life' => $devices()->nearingEndOfLife()->count(),
            ],
            'recentDevices' => $devices()->with('lab')->latest()->latest('id')->limit(5)->get(),
            'recentFaults' => $faults()->with(['device.lab', 'faultType', 'technician'])->latest()->latest('id')->limit(5)->get(),
            'upcomingMaintenances' => $maintenances()->with(['device.lab', 'technician'])->upcoming()->oldest('scheduled_date')->limit(5)->get(),
            'overdueMaintenances' => $maintenances()->with(['device.lab', 'technician'])->overdue()->oldest('scheduled_date')->limit(5)->get(),
            'assignedFaults' => $user->assignedFaults()->open()->with(['device.lab', 'faultType', 'technician'])->latest()->get(),
            'devicesNearingEndOfLife' => $devices()->nearingEndOfLife()->with('lab')->orderBy('retires_on')->limit(5)->get(),
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
