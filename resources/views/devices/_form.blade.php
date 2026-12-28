@php
    $device ??= null;
@endphp
<div class="form-grid">
  <label>{{ __('ui.fields.name') }} *
    <input type="text" name="name" value="{{ old('name', $device?->name) }}" maxlength="255" required>
    <x-field-error field="name" />
  </label>
  <label>{{ __('ui.fields.serial_number') }} *
    <input type="text" name="serial_number" value="{{ old('serial_number', $device?->serial_number) }}" maxlength="255" required>
    <x-field-error field="serial_number" />
  </label>
  <label>{{ __('ui.fields.lab') }} *
    <select name="lab_id" required>
      <option value="">{{ __('ui.common.choose') }}</option>
      @foreach ($labs as $lab)
        <option value="{{ $lab->id }}" @selected(old('lab_id', $device?->lab_id) == $lab->id)>{{ $lab->name }}</option>
      @endforeach
    </select>
    <x-field-error field="lab_id" />
  </label>
  <label>{{ __('ui.fields.type') }} *
    <select name="type" required>
      @foreach ($types as $value => $label)
        <option value="{{ $value }}" @selected(old('type', $device?->type->value) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <x-field-error field="type" />
  </label>
  <label>{{ __('ui.fields.status') }}
    <select name="status">
      @foreach ($statuses as $value => $label)
        <option value="{{ $value }}" @selected(old('status', $device?->status->value) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <x-field-error field="status" />
  </label>
  <label>{{ __('ui.fields.brand') }}
    <input type="text" name="brand" value="{{ old('brand', $device?->brand) }}" maxlength="255">
    <x-field-error field="brand" />
  </label>
  <label>{{ __('ui.fields.model') }}
    <input type="text" name="model" value="{{ old('model', $device?->model) }}" maxlength="255">
    <x-field-error field="model" />
  </label>
  <label>{{ __('ui.fields.purchase_date') }}
    <input type="date" name="purchase_date" value="{{ old('purchase_date', $device?->purchase_date?->toDateString()) }}" max="{{ today()->toDateString() }}">
    <x-field-error field="purchase_date" />
  </label>
  <label>{{ __('ui.fields.in_service_date') }}
    <input type="date" name="in_service_date" value="{{ old('in_service_date', $device?->in_service_date?->toDateString()) }}" max="{{ today()->toDateString() }}">
    <x-field-error field="in_service_date" />
  </label>
  <label>{{ __('ui.fields.location_in_lab') }}
    <input type="text" name="location" value="{{ old('location', $device?->location) }}" maxlength="255">
    <x-field-error field="location" />
  </label>
  <label>{{ __('ui.fields.warranty_expires_on') }}
    <input type="date" name="warranty_expires_on" value="{{ old('warranty_expires_on', $device?->warranty_expires_on?->toDateString()) }}">
    <x-field-error field="warranty_expires_on" />
  </label>
  <label>{{ __('ui.fields.warranty_info') }}
    <input type="text" name="warranty_info" value="{{ old('warranty_info', $device?->warranty_info) }}" maxlength="255">
    <x-field-error field="warranty_info" />
  </label>
  <label>{{ __('ui.fields.expected_lifetime_years') }}
    <input type="number" name="expected_lifetime_years" value="{{ old('expected_lifetime_years', $device?->expected_lifetime_years) }}" min="1" max="50">
    <x-field-error field="expected_lifetime_years" />
  </label>
  <label class="full-field">{{ __('ui.fields.specifications') }}
    <textarea name="specifications" rows="3" maxlength="2000">{{ old('specifications', $device?->specifications) }}</textarea>
    <x-field-error field="specifications" />
  </label>
  <label class="full-field">{{ __('ui.fields.notes') }}
    <textarea name="notes" rows="3" maxlength="2000">{{ old('notes', $device?->notes) }}</textarea>
    <x-field-error field="notes" />
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ $device ? route('devices.show', $device) : route('devices.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
