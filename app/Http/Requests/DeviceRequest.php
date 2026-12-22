<?php

namespace App\Http\Requests;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Models\Device;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class DeviceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $device = $this->route('device');

        return $device
            ? $this->user()->can('update', $device)
            : $this->user()->can('create', Device::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lab_id' => ['required', $this->labExists()],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DeviceType::class)],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:255', Rule::unique('devices')->ignore($this->route('device'))],
            'specifications' => ['nullable', 'string', 'max:2000'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expected_lifetime_years' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['sometimes', 'required', Rule::enum(DeviceStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Supervisors may only place devices in the labs they supervise.
     */
    private function labExists(): Exists
    {
        return Rule::exists('labs', 'id')->when(
            $this->user()->isSupervisor(),
            fn (Exists $rule) => $rule->where('supervisor_id', $this->user()->id),
        );
    }
}
