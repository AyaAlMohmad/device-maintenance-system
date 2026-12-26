<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignFaultRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('fault'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * An empty value removes the current assignment. Supervisors choose among their own technicians.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'assigned_to' => ['present', 'nullable', Rule::in(User::techniciansAssignableBy($this->user())->pluck('id'))],
        ];
    }
}
