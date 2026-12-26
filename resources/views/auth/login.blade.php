@extends('layouts.guest')

@section('title', __('ui.auth.login'))

@section('content')
  <h1 class="auth-title">{{ __('ui.auth.login') }}</h1>
  <p class="auth-hint">{{ __('ui.auth.login_hint') }}</p>
  <form method="POST" action="{{ route('login.store') }}">
    @csrf
    <div class="form-grid auth-fields">
      <label>{{ __('ui.auth.login_field') }}
        <input type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr" @error('email') aria-invalid="true" @enderror>
        <x-field-error field="email" />
      </label>
      <label>{{ __('ui.fields.password') }}
        <input type="password" name="password" required autocomplete="current-password" dir="ltr" @error('password') aria-invalid="true" @enderror>
        <x-field-error field="password" />
      </label>
      <label class="checkbox-label">
        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
        {{ __('ui.fields.remember') }}
      </label>
    </div>
    <button type="submit" class="primary-btn auth-submit">{{ __('ui.auth.login') }}</button>
  </form>
@endsection
