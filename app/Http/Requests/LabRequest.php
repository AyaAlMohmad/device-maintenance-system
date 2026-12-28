<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LabRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $lab = $this->route('lab');

        return $lab
            ? $this->user()->can('update', $lab)
            : $this->user()->can('create', Lab::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only technicians of the lab's supervisor may be assigned with `technician_ids`.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $technicians = Rule::in(User::withRole(UserRole::Technician)->where('manager_id', $this->labSupervisorId())->pluck('id'));

        return [
            'technician_ids' => ['sometimes', 'nullable', 'array'],
            'technician_ids.*' => ['integer', 'distinct', $technicians],
            'name' => ['required', 'string', 'max:255', Rule::unique('labs')->ignore($this->route('lab'))],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_id' => $this->user()->can('assignDepartment', Lab::class)
                ? ['nullable', Rule::exists('departments', 'id')]
                : ['exclude'],
            'supervisor_id' => $this->user()->can('assignSupervisor', Lab::class)
                ? ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Supervisor)]
                : ['exclude'],
        ];
    }

    /**
     * The supervisor the lab will have once saved; -1 when there is none.
     */
    private function labSupervisorId(): int
    {
        $supervisorId = $this->user()->can('assignSupervisor', Lab::class) && $this->has('supervisor_id')
            ? $this->input('supervisor_id')
            : $this->route('lab')?->supervisor_id;

        return is_numeric($supervisorId) ? (int) $supervisorId : -1;
    }
}
