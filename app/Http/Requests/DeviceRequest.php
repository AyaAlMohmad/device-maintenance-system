<?php

namespace App\Http\Requests;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\Lab;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'lab_id' => ['required', Rule::in(Lab::visibleTo($this->user())->pluck('id'))],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DeviceType::class)],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:255', Rule::unique('devices')->ignore($this->route('device'))],
            'specifications' => ['nullable', 'string', 'max:2000'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'in_service_date' => ['nullable', 'date', 'before_or_equal:today', Rule::when($this->filled('purchase_date'), ['after_or_equal:purchase_date'])],
            'warranty_expires_on' => ['nullable', 'date'],
            'warranty_info' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'expected_lifetime_years' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['sometimes', 'required', Rule::enum(DeviceStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
