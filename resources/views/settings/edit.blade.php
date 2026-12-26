@extends('layouts.app')

@section('title', __('ui.nav.system_settings'))

@section('content')
  @include('partials.settings-tabs')

  <div class="page-heading">
    <div>
      <p class="eyebrow">{{ __('ui.settings.eyebrow') }}</p>
      <h1>{{ __('ui.nav.system_settings') }}</h1>
      <p class="subheading">{{ __('ui.settings.subtitle') }}</p>
    </div>
  </div>

  <article class="panel settings-panel">
    <h2>{{ __('ui.settings.institute') }}</h2>
    <form method="POST" action="{{ route('settings.update') }}">
      @csrf
      @method('PUT')
      <div class="form-grid">
        <label>{{ __('ui.fields.institute_name') }} *
          <input type="text" name="institute_name" value="{{ old('institute_name', $settings['institute_name']) }}" maxlength="255" required>
          <x-field-error field="institute_name" />
        </label>
        <label>{{ __('ui.fields.email') }}
          <input type="email" name="email" value="{{ old('email', $settings['email']) }}" maxlength="255">
          <x-field-error field="email" />
        </label>
        <label>{{ __('ui.fields.phone') }}
          <input type="tel" name="phone" value="{{ old('phone', $settings['phone']) }}" maxlength="50">
          <x-field-error field="phone" />
        </label>
        <label>{{ __('ui.fields.timezone') }} *
          <select name="timezone" required>
            @foreach (App\Models\Setting::TIMEZONES as $timezone)
              <option value="{{ $timezone }}" @selected(old('timezone', $settings['timezone']) === $timezone)>{{ $timezone }}</option>
            @endforeach
          </select>
          <x-field-error field="timezone" />
        </label>
      </div>
      <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button></div>
    </form>
  </article>
@endsection
