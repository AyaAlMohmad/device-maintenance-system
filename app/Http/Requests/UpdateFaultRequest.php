<?php

namespace App\Http\Requests;

use App\Enums\FaultSeverity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaultRequest extends FormRequest
{
    use ReadsOccurrenceTime;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('fault'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fault_type_id' => ['required', Rule::exists('fault_types', 'id')],
            'description' => ['required', 'string', 'max:2000'],
            'severity' => ['required', Rule::enum(FaultSeverity::class)],
            'occurred_at' => $this->occurredAtRules(),
        ];
    }
}
