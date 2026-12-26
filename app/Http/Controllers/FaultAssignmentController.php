<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignFaultRequest;
use App\Models\Fault;
use App\Notifications\EventNotifier;
use Illuminate\Http\RedirectResponse;

class FaultAssignmentController extends Controller
{
    public function update(AssignFaultRequest $request, Fault $fault, EventNotifier $notifier): RedirectResponse
    {
        $previousId = $fault->assigned_to;
        $fault->update($request->validated());

        if ($fault->wasChanged('assigned_to')) {
            $notifier->faultAssigned($fault, $request->user(), $previousId);
        }

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.assigned'));
    }
}
