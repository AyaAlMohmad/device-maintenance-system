<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\LabRequest;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LabController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Lab::class);

        return view('labs.index', [
            'labs' => Lab::with('supervisor')->withCount('devices')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Lab::class);

        return view('labs.create', ['supervisors' => $this->supervisors()]);
    }

    public function store(LabRequest $request): RedirectResponse
    {
        $lab = Lab::create($request->validated());

        return redirect()->route('labs.show', $lab)->with('success', __('messages.lab.created'));
    }

    public function show(Lab $lab): View
    {
        Gate::authorize('view', $lab);

        return view('labs.show', [
            'lab' => $lab->load('supervisor'),
            'devices' => $lab->devices()->orderBy('name')->paginate(15),
        ]);
    }

    public function edit(Lab $lab): View
    {
        Gate::authorize('update', $lab);

        return view('labs.edit', ['lab' => $lab, 'supervisors' => $this->supervisors()]);
    }

    public function update(LabRequest $request, Lab $lab): RedirectResponse
    {
        $lab->update($request->validated());

        return redirect()->route('labs.show', $lab)->with('success', __('messages.lab.updated'));
    }

    public function destroy(Lab $lab): RedirectResponse
    {
        Gate::authorize('delete', $lab);

        if ($lab->devices()->exists()) {
            return back()->with('error', __('messages.lab.has_devices'));
        }

        $lab->delete();

        return redirect()->route('labs.index')->with('success', __('messages.lab.deleted'));
    }

    /**
     * @return Collection<int, User>
     */
    private function supervisors(): Collection
    {
        return User::withRole(UserRole::Supervisor)->orderBy('name')->get(['id', 'name']);
    }
}
