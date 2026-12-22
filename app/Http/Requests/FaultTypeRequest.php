<?php

namespace App\Http\Requests;

use App\Models\FaultType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FaultTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $faultType = $this->route('fault_type');

        return $faultType
            ? $this->user()->can('update', $faultType)
            : $this->user()->can('create', FaultType::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('fault_types')->ignore($this->route('fault_type'))],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
