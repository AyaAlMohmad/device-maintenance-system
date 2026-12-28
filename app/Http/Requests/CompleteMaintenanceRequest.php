<?php

namespace App\Http\Requests;

use App\Enums\CalibrationResult;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteMaintenanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('complete', $this->route('maintenance'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'result' => [Rule::requiredIf($this->route('maintenance')->isCalibration()), 'nullable', Rule::enum(CalibrationResult::class)],
            'performed_by' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'spare_parts' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
