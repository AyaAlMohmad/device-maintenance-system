<?php

namespace App\Http\Controllers;

use App\Actions\StartMaintenance;
use App\Models\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MaintenanceStartController extends Controller
{
    public function update(Request $request, Maintenance $maintenance, StartMaintenance $startMaintenance): RedirectResponse
    {
        Gate::authorize('start', $maintenance);

        $startMaintenance->handle($maintenance, $request->user());

        return redirect()->route('maintenances.show', $maintenance)->with('success', __('messages.maintenance.started'));
    }
}
