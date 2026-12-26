@php
    $user ??= null;
@endphp
<div class="form-grid">
  <label>{{ __('ui.fields.name') }} *
    <input type="text" name="name" value="{{ old('name', $user?->name) }}" maxlength="255" required>
    <x-field-error field="name" />
  </label>
  <label>{{ __('ui.fields.username') }}
    <input type="text" name="username" value="{{ old('username', $user?->username) }}" minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+" autocomplete="off">
    <x-field-error field="username" />
  </label>
  <label>{{ __('ui.fields.email') }} *
    <input type="email" name="email" value="{{ old('email', $user?->email) }}" maxlength="255" required>
    <x-field-error field="email" />
  </label>
  @if (count($roles) > 1)
    <label>{{ __('ui.fields.role') }} *
      <select name="role" required data-role-select>
        @foreach ($roles as $value => $label)
          <option value="{{ $value }}" @selected(old('role', $user?->role->value) === $value)>{{ $label }}</option>
        @endforeach
      </select>
      <x-field-error field="role" />
    </label>
  @else
    <input type="hidden" name="role" value="{{ array_key_first($roles) }}">
  @endif
  @if ($managers !== null && isset($roles['technician']))
    <label data-for-role="technician">{{ __('ui.fields.manager') }}
      <select name="manager_id" data-manager-select>
        <option value="">{{ __('ui.common.unassigned') }}</option>
        @foreach ($managers as $manager)
          <option value="{{ $manager->id }}" @selected(old('manager_id', $user?->manager_id) == $manager->id)>{{ $manager->name }}</option>
        @endforeach
      </select>
      <small>{{ __('ui.users.manager_hint') }}</small>
      <x-field-error field="manager_id" />
    </label>
  @endif
  <label>{{ __('ui.fields.department') }}
    <input type="text" name="department" value="{{ old('department', $user?->department) }}" maxlength="255">
    <x-field-error field="department" />
  </label>
  @if (isset($roles['technician']))
    @php
        $assignedLabIds = (array) old('lab_ids', $user?->assignedLabs->modelKeys() ?? []);
    @endphp
    <fieldset class="full-field check-list" data-for-role="technician">
      <legend>{{ __('ui.fields.assigned_labs') }}</legend>
      <input type="hidden" name="lab_ids" value="">
      @forelse ($labs as $lab)
        <label class="checkbox-label" @if ($managers !== null) data-manager="{{ $lab->supervisor_id }}" @endif>
          <input type="checkbox" name="lab_ids[]" value="{{ $lab->id }}" @checked(in_array($lab->id, $assignedLabIds))>
          {{ $lab->name }}@if ($managers !== null) — {{ $lab->supervisor->name }}@endif
        </label>
      @empty
        <p class="note">{{ __('ui.common.empty') }}</p>
      @endforelse
      <p class="note">{{ __('ui.users.labs_hint') }}</p>
      <x-field-error field="lab_ids" />
      <x-field-error field="lab_ids.*" />
    </fieldset>
  @endif
  @unless ($user?->is(auth()->user()))
    <label class="checkbox-label">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))>
      {{ __('ui.fields.is_active') }}
      <x-field-error field="is_active" />
    </label>
  @endunless
  <label>{{ __('ui.fields.password') }}{{ $user ? '' : ' *' }}
    <input type="password" name="password" autocomplete="new-password" @required(! $user)>
    @if ($user)
      <small>{{ __('ui.users.password_hint') }}</small>
    @endif
    <x-field-error field="password" />
  </label>
  <label>{{ __('ui.fields.password_confirmation') }}
    <input type="password" name="password_confirmation" autocomplete="new-password" @required(! $user)>
  </label>
</div>
<div class="modal-actions">
  <button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button>
  <a class="secondary-btn" href="{{ route('users.index') }}">{{ __('ui.actions.cancel') }}</a>
</div>
