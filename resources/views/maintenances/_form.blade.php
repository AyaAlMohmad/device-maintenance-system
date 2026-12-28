@php
    $maintenance ??= null;
    $selectedDeviceId ??= null;
    $linkedFault ??= null;
@endphp
<div class="form-grid">
  @if ($maintenance)
    <label>{{ __('ui.fields.device') }} *
      <select name="device_id" required>
        @foreach ($devices as $device)
          <option value="{{ $device->id }}" @selected(old('device_id', $maintenance->device_id) == $device->id)>{{ $device->name }} — {{ $device->serial_number }} ({{ $device->lab->name }})</option>
        @endforeach
      </select>
      <x-field-error field="device_id" />
    </label>
  @elseif ($linkedFault)
    <label class="full-field">{{ __('ui.fields.device') }}
      <input type="text" value="{{ $devices->find($linkedFault->device_id)?->name }}" disabled>
      <input type="hidden" name="device_ids[]" value="{{ $linkedFault->device_id }}">
      <input type="hidden" name="fault_id" value="{{ $linkedFault->id }}">
      <small>{{ __('ui.maintenances.linked_fault', ['id' => $linkedFault->id]) }}</small>
      <x-field-error field="fault_id" />
      <x-field-error field="device_ids.0" />
    </label>
  @else
    <label class="full-field">{{ __('ui.fields.devices') }} *
      <select name="device_ids[]" multiple size="6" required>
        @foreach ($devices as $device)
          <option value="{{ $device->id }}" @selected(in_array($device->id, (array) old('device_ids', [$selectedDeviceId])))>{{ $device->name }} — {{ $device->serial_number }} ({{ $device->lab->name }})</option>
        @endforeach
      </select>
      <small>{{ __('ui.maintenances.multi_hint') }}</small>
      <x-field-error field="device_ids" />
      <x-field-error field="device_ids.*" />
      <x-field-error field="device_id" />
    </label>
  @endif
  @if ($linkedFault)
    <label>{{ __('ui.fields.type') }}
      <input type="text" value="{{ App\Enums\MaintenanceType::Corrective->label() }}" disabled>
      <input type="hidden" name="type" value="{{ App\Enums\MaintenanceType::Corrective->value }}">
    </label>
  @else
    <label>{{ __('ui.fields.type') }}
      <select name="type">
        @foreach ($types as $value => $label)
          <option value="{{ $value }}" @selected(old('type', $maintenance?->type->value) === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <x-field-error field="type" />
    </label>
  @endif
  <label>{{ __('ui.fields.category') }}
    <select name="category">
      <option value="">{{ __('ui.common.none') }}</option>
      @foreach ($categories as $value => $label)
        <option value="{{ $value }}" @selected(old('category', $maintenance?->category?->value) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <x-field-error field="category" />
  </label>
  <label>{{ __('ui.fields.performed_by') }}
    <input type="text" name="performed_by" value="{{ old('performed_by', $maintenance?->performed_by) }}" maxlength="255">
    <x-field-error field="performed_by" />
  </label>
  <label>{{ __('ui.fields.title') }} *
    <input type="text" name="title" value="{{ old('title', $maintenance?->title ?? ($linkedFault ? __('ui.maintenances.corrective_title', ['id' => $linkedFault->id]) : null)) }}" maxlength="255" required>
    <x-field-error field="title" />
  </label>
  <label>{{ __('ui.fields.technician') }}
    <select name="technician_id">
      @can('chooseTechnician', App\Models\Maintenance::class)
        <option value="">{{ __('ui.common.unassigned') }}</option>
      @endcan
      @foreach ($technicians as $technician)
        <option value="{{ $technician->id }}" @selected(old('technician_id', $maintenance?->technician_id) == $technician->id)>{{ $technician->name }}</option>
      @endforeach
    </select>
    <x-field-error field="technician_id" />
  </label>
  <label>{{ __('ui.fields.scheduled_date') }} *
    <input type="date" name="scheduled_date" value="{{ old('scheduled_date', $maintenance?->scheduled_date->toDateString()) }}" required>
    <x-field-error field="scheduled_date" />
  </label>
  <label>{{ __('ui.fields.interval_days') }}
    <input type="number" name="interval_days" value="{{ old('interval_days', $maintenance?->interval_days) }}" min="1" max="3650">
    <x-field-error field="interval_days" />
  </label>
  {{-- Submitting a status for a completed maintenance would reopen it. --}}
  @if ($maintenance?->status !== App\Enums\MaintenanceStatus::Completed)
    <label>{{ __('ui.fields.status') }}
      <select name="status">
        @foreach ([$maintenance?->status === App\Enums\MaintenanceStatus::InProgress ? App\Enums\MaintenanceStatus::InProgress : App\Enums\MaintenanceStatus::Scheduled, App\Enums\MaintenanceStatus::Cancelled] as $status)
          <option value="{{ $status->value }}" @selected(old('status', $maintenance?->status->value) === $status->value)>{{ $status->label() }}</option>
        @endforeach
      </select>
      <x-field-error field="status" />
    </label>
  @endif
  <label class="full-field">{{ __('ui.fields.description') }}
    <textarea name="description" rows="3" maxlength="2000">{{ old('description', $maintenance?->description) }}</textarea>
    <x-field-error field="description" />
  </label>
  <label class="full-field">{{ __('ui.fields.spare_parts') }}
    <textarea name="spare_parts" rows="2" maxlength="1000">{{ old('spare_parts', $maintenance?->spare_parts) }}</textarea>
    <x-field-error field="spare_parts" />
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ $maintenance ? route('maintenances.show', $maintenance) : route('maintenances.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
