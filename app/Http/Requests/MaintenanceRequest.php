<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceCategory;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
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
     * Those who cannot choose a technician take the work on themselves.
     */
    protected function prepareForValidation(): void
    {
        if ($this->user()->cannot('chooseTechnician', Maintenance::class)) {
            $this->merge(['technician_id' => $this->user()->id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * `interval_days` makes the maintenance periodic. Completion is not accepted
     * here because it has its own endpoint that schedules the next occurrence,
     * and work is started through its own endpoint too. A new maintenance may
     * target several devices at once with `device_ids`.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maintenance = $this->route('maintenance');
        $statuses = [MaintenanceStatus::Scheduled, MaintenanceStatus::Cancelled];

        if ($maintenance?->status === MaintenanceStatus::InProgress) {
            $statuses = [MaintenanceStatus::InProgress, MaintenanceStatus::Cancelled];
        }

        $device = Rule::in(Device::visibleTo($this->user(), $maintenance?->device_id)->pluck('id'));
        $technician = Rule::in(User::techniciansAssignableBy($this->user(), $maintenance?->technician_id)->pluck('id'));

        $deviceIds = array_values(array_filter((array) ($this->input('device_ids') ?: $this->input('device_id')), is_numeric(...)));
        $faults = count($deviceIds) === 1
            ? Fault::visibleTo($this->user())->where('device_id', $deviceIds[0])->pluck('id')
            : [];

        $deviceRules = $maintenance
            ? ['device_id' => ['required', $device]]
            : [
                'device_id' => ['required_without:device_ids', 'nullable', $device],
                'device_ids' => ['sometimes', 'required', 'array'],
                'device_ids.*' => ['integer', 'distinct', $device],
            ];

        return [
            ...$deviceRules,
            'technician_id' => ['nullable', $technician],
            'fault_id' => ['nullable', Rule::in($faults)],
            'spare_parts' => ['nullable', 'string', 'max:1000'],
            'type' => ['sometimes', 'required', Rule::enum(MaintenanceType::class)],
            'category' => ['nullable', Rule::enum(MaintenanceCategory::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'performed_by' => ['nullable', 'string', 'max:255'],
            'scheduled_date' => ['required', 'date'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'status' => ['sometimes', 'required', Rule::enum(MaintenanceStatus::class)->only($statuses)],
        ];
    }
}
