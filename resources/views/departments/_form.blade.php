@php
    $department ??= null;
@endphp
<div class="form-grid">
  <label class="full-field">{{ __('ui.fields.name') }} *
    <input type="text" name="name" value="{{ old('name', $department?->name) }}" maxlength="255" required>
    <x-field-error field="name" />
  </label>
  <label class="full-field">{{ __('ui.fields.description') }}
    <textarea name="description" rows="3" maxlength="2000">{{ old('description', $department?->description) }}</textarea>
    <x-field-error field="description" />
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ route('departments.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
