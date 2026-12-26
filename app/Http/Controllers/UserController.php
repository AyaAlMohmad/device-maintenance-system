<?php

namespace App\Http\Controllers;

use App\Actions\SaveUser;
use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\Lab;
use App\Models\User;
use App\Notifications\AccountNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Supervisors only see the technicians belonging to them.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->only(['role']);
        $user = $request->user();
        $users = $user->isSupervisor()
            ? $user->technicians()->getQuery()->withRole(UserRole::Technician)
            : User::query();

        return view('users.index', [
            'users' => $users
                ->with('manager')
                ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'roles' => $user->isSupervisor()
                ? [UserRole::Technician->value => UserRole::Technician->label()]
                : UserRole::options(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', $this->formOptions($request->user()));
    }

    public function store(UserRequest $request, SaveUser $saveUser): RedirectResponse
    {
        $data = $request->validated();

        if ($request->user()->isSupervisor()) {
            $data['manager_id'] = $request->user()->id;
        }

        $saveUser->handle($request->user(), new User, $data);

        return redirect()->route('users.index')->with('success', __('messages.user.created'));
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', ['user' => $user, ...$this->formOptions($request->user(), $user)]);
    }

    public function update(UserRequest $request, User $user, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->handle($request->user(), $user, array_filter($request->validated(), fn (mixed $value, string $key): bool => $key !== 'password' || $value !== null, ARRAY_FILTER_USE_BOTH));

        return redirect()->route('users.index')->with('success', __('messages.user.updated'));
    }

    public function destroy(Request $request, User $user, AccountNotifier $notifier): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $released = $user->technicians()->get();
        $user->delete();
        $notifier->deleted($user, $request->user());
        $notifier->released($released, $request->user());

        return redirect()->route('users.index')->with('success', __('messages.user.deleted'));
    }

    /**
     * Get the roles the actor may choose, the labs a technician may be given and,
     * for admins, the supervisors to choose from.
     *
     * @return array{roles: array<string, string>, managers: Collection<int, User>|null, labs: Collection<int, Lab>}
     */
    private function formOptions(User $actor, ?User $user = null): array
    {
        return [
            'roles' => collect(UserRole::cases())
                ->filter(fn (UserRole $role): bool => $actor->can('assignRole', [User::class, $role, $user]))
                ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
                ->all(),
            'managers' => $actor->can('assignManager', User::class)
                ? User::withRole(UserRole::Supervisor)->orderBy('name')->get(['id', 'name'])
                : null,
            'labs' => $actor->isSupervisor()
                ? Lab::visibleTo($actor)->orderBy('name')->get(['id', 'name', 'supervisor_id'])
                : Lab::with('supervisor:id,name')->whereNotNull('supervisor_id')->orderBy('name')->get(['id', 'name', 'supervisor_id']),
        ];
    }
}
