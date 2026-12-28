@php
    $lab ??= null;
@endphp
<div class="form-grid">
  <label>{{ __('ui.fields.name') }} *
    <input type="text" name="name" value="{{ old('name', $lab?->name) }}" maxlength="255" required>
    <x-field-error field="name" />
  </label>
  <label>{{ __('ui.fields.location') }}
    <input type="text" name="location" value="{{ old('location', $lab?->location) }}" maxlength="255">
    <x-field-error field="location" />
  </label>
  @can('assignDepartment', App\Models\Lab::class)
    <label>{{ __('ui.fields.department') }}
      <select name="department_id">
        <option value="">{{ __('ui.common.choose') }}</option>
        @foreach ($departments as $department)
          <option value="{{ $department->id }}" @selected(old('department_id', $lab?->department_id) == $department->id)>{{ $department->name }}</option>
        @endforeach
      </select>
      <x-field-error field="department_id" />
    </label>
  @endcan
  @can('assignSupervisor', App\Models\Lab::class)
    <label>{{ __('ui.fields.supervisor') }}
      <select name="supervisor_id" data-manager-select>
        <option value="">{{ __('ui.common.choose') }}</option>
        @foreach ($supervisors as $supervisor)
          <option value="{{ $supervisor->id }}" @selected(old('supervisor_id', $lab?->supervisor_id) == $supervisor->id)>{{ $supervisor->name }}</option>
        @endforeach
      </select>
      <x-field-error field="supervisor_id" />
    </label>
  @endcan
  @php
      $assignedIds = (array) old('technician_ids', $lab?->technicians->modelKeys() ?? []);
  @endphp
  <fieldset class="full-field check-list">
    <legend>{{ __('ui.fields.technicians') }}</legend>
    <input type="hidden" name="technician_ids" value="">
    @forelse ($technicians as $technician)
      <label class="checkbox-label" @if ($supervisors !== null) data-manager="{{ $technician->manager_id }}" @endif>
        <input type="checkbox" name="technician_ids[]" value="{{ $technician->id }}" @checked(in_array($technician->id, $assignedIds))>
        {{ $technician->name }}
      </label>
    @empty
      <p class="note">{{ __('ui.common.empty') }}</p>
    @endforelse
    <x-field-error field="technician_ids" />
    <x-field-error field="technician_ids.*" />
  </fieldset>
  <label class="full-field">{{ __('ui.fields.description') }}
    <textarea name="description" rows="3" maxlength="2000">{{ old('description', $lab?->description) }}</textarea>
    <x-field-error field="description" />
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ $lab ? route('labs.show', $lab) : route('labs.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
