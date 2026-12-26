<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user
            ? $this->user()->can('update', $user)
            : $this->user()->can('create', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The password is only required when creating a user; leaving it empty
     * on update keeps the current one. Admins cannot deactivate themselves.
     * The roles depend on who is saving, and only admins submit `manager_id`.
     * Technicians may be given labs of their supervisor with `lab_ids`.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $roles = array_values(array_filter(
            UserRole::cases(),
            fn (UserRole $role): bool => $this->user()->can('assignRole', [User::class, $role, $user]),
        ));
        $managerRules = $this->user()->can('assignManager', User::class)
            ? ['manager_id' => ['exclude_unless:role,'.UserRole::Technician->value, 'nullable', Rule::exists('users', 'id')->where('role', UserRole::Supervisor)]]
            : [];

        $labs = Rule::in(Lab::where('supervisor_id', $this->supervisorOfTechnician())->pluck('id'));
        $forTechnicians = 'exclude_unless:role,'.UserRole::Technician->value;

        return [
            ...$managerRules,
            'lab_ids' => [$forTechnicians, 'sometimes', 'nullable', 'array'],
            'lab_ids.*' => [$forTechnicians, 'integer', 'distinct', $labs],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'min:3', 'max:50', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'department' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::enum(UserRole::class)->only($roles)],
            'is_active' => ['sometimes', 'boolean', Rule::when((bool) $user?->is($this->user()), ['accepted'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * The supervisor whose labs the saved technician may be given; -1 when there is none.
     */
    private function supervisorOfTechnician(): int
    {
        if ($this->user()->isSupervisor()) {
            return $this->user()->id;
        }

        $managerId = $this->has('manager_id') ? $this->input('manager_id') : $this->route('user')?->manager_id;

        return is_numeric($managerId) ? (int) $managerId : -1;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_active.accepted' => __('messages.user.cannot_deactivate_self'),
        ];
    }
}
