<?php

namespace App\Http\Controllers;

use App\Actions\SaveLab;
use App\Enums\UserRole;
use App\Http\Requests\LabRequest;
use App\Models\Department;
use App\Models\Lab;
use App\Models\User;
use App\Notifications\InventoryNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LabController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lab::class);

        return view('labs.index', [
            'labs' => Lab::visibleTo($request->user())->with(['supervisor', 'department'])->withCount(['devices', 'technicians' => fn ($query) => $query->whereColumn('users.manager_id', 'labs.supervisor_id')])->orderBy('name')->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Lab::class);

        return view('labs.create', $this->formOptions($request->user()));
    }

    public function store(LabRequest $request, SaveLab $saveLab): RedirectResponse
    {
        $saveLab->handle($request->user(), $lab = new Lab, $request->validated());

        return redirect()->route('labs.show', $lab)->with('success', __('messages.lab.created'));
    }

    public function show(Lab $lab): View
    {
        Gate::authorize('view', $lab);

        return view('labs.show', [
            'lab' => $lab->load(['supervisor', 'department']),
            'technicians' => $lab->technicians()->where('manager_id', $lab->supervisor_id ?? 0)->orderBy('name')->get(),
            'devices' => $lab->devices()->with('lab.department')->withExists(['faults', 'maintenances'])->orderBy('name')->paginate(15),
        ]);
    }

    public function edit(Request $request, Lab $lab): View
    {
        Gate::authorize('update', $lab);

        return view('labs.edit', ['lab' => $lab, ...$this->formOptions($request->user())]);
    }

    public function update(LabRequest $request, Lab $lab, SaveLab $saveLab): RedirectResponse
    {
        $saveLab->handle($request->user(), $lab, $request->validated());

        return redirect()->route('labs.show', $lab)->with('success', __('messages.lab.updated'));
    }

    public function destroy(Request $request, Lab $lab, InventoryNotifier $notifier): RedirectResponse
    {
        Gate::authorize('delete', $lab);

        if ($lab->devices()->exists()) {
            return back()->with('error', __('messages.lab.has_devices'));
        }

        $technicianIds = $lab->technicians()->pluck('users.id')->all();
        $lab->delete();
        $notifier->labDeleted($lab, $request->user(), $technicianIds);

        return redirect()->route('labs.index')->with('success', __('messages.lab.deleted'));
    }

    /**
     * Get the supervisors (for admins only) and the technicians who may be assigned:
     * a supervisor's own, or for admins every technician who has a supervisor.
     *
     * @return array{supervisors: Collection<int, User>|null, departments: Collection<int, Department>|null, technicians: Collection<int, User>}
     */
    private function formOptions(User $actor): array
    {
        $choosesSupervisor = $actor->can('assignSupervisor', Lab::class);

        return [
            'supervisors' => $choosesSupervisor
                ? User::withRole(UserRole::Supervisor)->orderBy('name')->get(['id', 'name'])
                : null,
            'departments' => $actor->can('assignDepartment', Lab::class)
                ? Department::orderBy('name')->get(['id', 'name'])
                : null,
            'technicians' => User::techniciansVisibleTo($actor)->whereNotNull('manager_id')->orderBy('name')->get(['id', 'name', 'manager_id']),
        ];
    }
}
