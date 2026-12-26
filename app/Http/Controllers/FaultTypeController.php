<?php

namespace App\Http\Controllers;

use App\Http\Requests\FaultTypeRequest;
use App\Models\FaultType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaultTypeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FaultType::class);

        return view('fault-types.index', [
            'faultTypes' => FaultType::withCount(['faults' => fn ($query) => $query->visibleTo($request->user())])->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', FaultType::class);

        return view('fault-types.create');
    }

    public function store(FaultTypeRequest $request): RedirectResponse
    {
        FaultType::create($request->validated());

        return redirect()->route('fault-types.index')->with('success', __('messages.fault_type.created'));
    }

    public function edit(FaultType $faultType): View
    {
        Gate::authorize('update', $faultType);

        return view('fault-types.edit', ['faultType' => $faultType]);
    }

    public function update(FaultTypeRequest $request, FaultType $faultType): RedirectResponse
    {
        $faultType->update($request->validated());

        return redirect()->route('fault-types.index')->with('success', __('messages.fault_type.updated'));
    }

    public function destroy(FaultType $faultType): RedirectResponse
    {
        Gate::authorize('delete', $faultType);

        if ($faultType->faults()->exists()) {
            return back()->with('error', __('messages.fault_type.in_use'));
        }

        $faultType->delete();

        return redirect()->route('fault-types.index')->with('success', __('messages.fault_type.deleted'));
    }
}
