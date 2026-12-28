<?php

namespace App\Http\Controllers;

use App\Actions\SummarizeReadiness;
use App\Enums\CalibrationResult;
use App\Enums\DeviceStatus;
use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Department;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Maintenance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Summarize devices, faults, maintenance, calibration and costs for the `from`/`to` period (default: the last 12 months).
     */
    public function index(Request $request, SummarizeReadiness $summarizeReadiness): View
    {
        Gate::authorize('viewReports', Maintenance::class);

        $user = $request->user();
        $departments = Department::visibleTo($user)->orderBy('name')->get(['id', 'name']);

        $filters = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::in($departments->modelKeys())],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $to = ($filters['to'] ?? null) ? today()->parse($filters['to']) : today();
        $from = ($filters['from'] ?? null) ? today()->parse($filters['from']) : $to->copy()->subYear();

        $departmentId = $filters['department_id'] ?? null;
        $devices = fn () => Device::visibleTo($user)->inDepartment($departmentId);
        $ofDepartment = fn (Builder $query) => $query->when($departmentId, fn (Builder $query) => $query->whereHas('device', fn (Builder $query) => $query->inDepartment($departmentId)));
        $completedMaintenances = fn () => Maintenance::visibleTo($user)
            ->where($ofDepartment)
            ->where('status', MaintenanceStatus::Completed)
            ->whereDate('completed_at', '>=', $from)
            ->whereDate('completed_at', '<=', $to);

        $inPeriod = fn (Builder $query) => $query->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to);
        $faults = fn () => Fault::visibleTo($user)->where($ofDepartment)->where($inPeriod);
        $readiness = $summarizeReadiness->handle($devices());
        $visibleInPeriod = fn (Builder $query) => $inPeriod($query)->visibleTo($user);

        return view('reports.index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), ...($departmentId ? ['department_id' => (int) $departmentId] : [])],
            'departments' => $departments,
            'readinessByDepartment' => $readiness['departments'],
            'readinessByLab' => $readiness['labs'],
            'openReplacementReports' => Fault::visibleTo($user)->where($ofDepartment)->open()->where('report_type', FaultReportType::ReplacementNeeded)->count(),
            'devicesByStatus' => $this->countBy($devices(), 'status', DeviceStatus::cases()),
            'faultsBySeverity' => $this->countBy($faults(), 'severity', FaultSeverity::cases()),
            'faultsByType' => $faults()->with('faultType:id,name')->get()
                ->countBy(fn (Fault $fault): string => $fault->faultType->name)
                ->sortDesc(),
            'mostFaultyDevices' => $devices()
                ->whereHas('faults', $visibleInPeriod)
                ->withCount(['faults' => $visibleInPeriod])
                ->with('lab:id,name')
                ->orderByDesc('faults_count')
                ->limit(10)
                ->get(),
            'maintenanceCostTotal' => (float) $completedMaintenances()->sum('cost'),
            'maintenanceCostByType' => collect(MaintenanceType::cases())->mapWithKeys(fn (MaintenanceType $type): array => [
                $type->value => (float) $completedMaintenances()->where('type', $type)->sum('cost'),
            ]),
            'maintenanceCostByMonth' => $completedMaintenances()->get(['completed_at', 'cost'])
                ->groupBy(fn (Maintenance $maintenance): string => $maintenance->completed_at->format('Y-m'))
                ->map(fn ($group): float => (float) $group->sum('cost'))
                ->sortKeys(),
            'completedMaintenances' => $completedMaintenances()->where('type', '!=', MaintenanceType::Calibration)->count(),
            'completedCalibrations' => $completedMaintenances()->where('type', MaintenanceType::Calibration)->count(),
            'calibrationsByResult' => $this->countBy(
                $completedMaintenances()->where('type', MaintenanceType::Calibration),
                'result',
                CalibrationResult::cases(),
            ),
            'devicesNearingEndOfLife' => $devices()->nearingEndOfLife()->with('lab:id,name')->orderBy('retires_on')->get(),
        ]);
    }

    /**
     * Count the rows of the query per enum case, including cases without rows.
     *
     * @param  list<\BackedEnum>  $cases
     * @return array<string, int>
     */
    private function countBy(Builder $query, string $column, array $cases): array
    {
        $counts = $query->toBase()->selectRaw("{$column}, count(*) as total")->groupBy($column)->pluck('total', $column);

        return collect($cases)->mapWithKeys(fn (\BackedEnum $case): array => [$case->value => (int) $counts->get($case->value, 0)])->all();
    }
}
