<?php

namespace App\Http\Requests;

use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Models\Device;
use App\Models\Fault;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaultRequest extends FormRequest
{
    use ReadsOccurrenceTime;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Fault::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', Rule::in(Device::visibleTo($this->user())->pluck('id'))],
            'fault_type_id' => ['required', Rule::exists('fault_types', 'id')],
            'description' => ['required', 'string', 'max:2000'],
            'severity' => ['required', Rule::enum(FaultSeverity::class)],
            'report_type' => ['sometimes', 'required', Rule::enum(FaultReportType::class)],
            'occurred_at' => $this->occurredAtRules(),
        ];
    }
}
