<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignFaultRequest;
use App\Models\Fault;
use Illuminate\Http\RedirectResponse;

class FaultAssignmentController extends Controller
{
    public function update(AssignFaultRequest $request, Fault $fault): RedirectResponse
    {
        $fault->update($request->validated());

        return redirect()->route('faults.show', $fault)->with('success', __('messages.fault.assigned'));
    }
}
