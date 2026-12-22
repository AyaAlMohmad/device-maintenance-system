<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Enums\UserRole;
use App\Models\Maintenance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $maintenance = $this->route('maintenance');

        return $maintenance
            ? $this->user()->can('update', $maintenance)
            : $this->user()->can('create', Maintenance::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * `interval_days` makes the maintenance periodic. Completion is not accepted
     * here because it has its own endpoint that schedules the next occurrence.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', Rule::exists('devices', 'id')],
            'technician_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Technician)],
            'type' => ['sometimes', 'required', Rule::enum(MaintenanceType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'scheduled_date' => ['required', 'date'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => [
                'sometimes',
                'required',
                Rule::enum(MaintenanceStatus::class)->only([MaintenanceStatus::Scheduled, MaintenanceStatus::Cancelled]),
            ],
        ];
    }
}
