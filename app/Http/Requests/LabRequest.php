<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Lab;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('labs')->ignore($this->route('lab'))],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'supervisor_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Supervisor)],
        ];
    }
}
