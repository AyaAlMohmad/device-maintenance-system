<?php

namespace App\Http\Controllers;

use App\Actions\CompleteMaintenance;
use App\Http\Requests\CompleteMaintenanceRequest;
use App\Models\Maintenance;
use Illuminate\Http\RedirectResponse;

class MaintenanceCompletionController extends Controller
{
    public function store(CompleteMaintenanceRequest $request, Maintenance $maintenance, CompleteMaintenance $completeMaintenance): RedirectResponse
    {
        $next = $completeMaintenance->handle($maintenance, $request->user(), $request->validated('notes'), $request->validated('result'), $request->validated('cost'), $request->validated('performed_by'), $request->validated('spare_parts'));

        return redirect()->route('maintenances.show', $maintenance)->with('success', $next
            ? __('messages.maintenance.completed_next_scheduled', ['date' => $next->scheduled_date->toDateString()])
            : __('messages.maintenance.completed'));
    }
}
