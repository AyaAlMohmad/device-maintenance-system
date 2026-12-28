@php
    $fault ??= null;
@endphp
<div class="form-grid">
  @unless ($fault)
    <label>{{ __('ui.fields.device') }} *
      <select name="device_id" required>
        <option value="">{{ __('ui.common.choose') }}</option>
        @foreach ($devices as $device)
          <option value="{{ $device->id }}" @selected(old('device_id', $selectedDeviceId) == $device->id)>{{ $device->name }} — {{ $device->serial_number }} ({{ $device->lab->name }})</option>
        @endforeach
      </select>
      <x-field-error field="device_id" />
    </label>
  @endunless
  @unless ($fault)
    <label>{{ __('ui.fields.report_type') }}
      <select name="report_type">
        @foreach ($reportTypes as $value => $label)
          <option value="{{ $value }}" @selected(old('report_type', 'breakdown') === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <x-field-error field="report_type" />
    </label>
  @endunless
  <label>{{ __('ui.fields.fault_type') }} *
    <select name="fault_type_id" required>
      <option value="">{{ __('ui.common.choose') }}</option>
      @foreach ($faultTypes as $faultType)
        <option value="{{ $faultType->id }}" @selected(old('fault_type_id', $fault?->fault_type_id) == $faultType->id)>{{ $faultType->name }}</option>
      @endforeach
    </select>
    <x-field-error field="fault_type_id" />
  </label>
  <label>{{ __('ui.fields.severity') }} *
    <select name="severity" required>
      @foreach ($severities as $value => $label)
        <option value="{{ $value }}" @selected(old('severity', $fault?->severity->value ?? 'medium') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <x-field-error field="severity" />
  </label>
  @php
      $timezone = App\Models\Setting::values()['timezone'];
  @endphp
  <label>{{ __('ui.fields.occurred_at') }}
    <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', $fault?->occurred_at?->copy()->setTimezone($timezone)->format('Y-m-d\TH:i')) }}" max="{{ now($timezone)->format('Y-m-d\TH:i') }}">
    <x-field-error field="occurred_at" />
  </label>
  <label class="full-field">{{ __('ui.fields.description') }} *
    <textarea name="description" rows="4" maxlength="2000" required>{{ old('description', $fault?->description) }}</textarea>
    <x-field-error field="description" />
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ $fault ? route('faults.show', $fault) : route('faults.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
