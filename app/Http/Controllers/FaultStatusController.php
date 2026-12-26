<?php

namespace App\Http\Controllers;

use App\Actions\UpdateFaultStatus;
use App\Enums\FaultStatus;
use App\Http\Requests\UpdateFaultStatusRequest;
use App\Models\Fault;
use Illuminate\Http\RedirectResponse;

class FaultStatusController extends Controller
{
    /**
     * A technician who progresses an unassigned fault takes ownership of it.
     */
    public function update(UpdateFaultStatusRequest $request, Fault $fault, UpdateFaultStatus $updateFaultStatus): RedirectResponse
    {
        if ($fault->assigned_to === null && $request->user()->isTechnician()) {
            $fault->assigned_to = $request->user()->id;
        }

        $updateFaultStatus->handle($fault, $request->user(), $request->enum('status', FaultStatus::class), $request->validated('resolution_notes'));

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.status_updated'));
    }
}
