@extends('layouts.app')

@section('title', __('ui.account.title'))

@section('content')
  @include('partials.settings-tabs')

  <div class="page-heading">
    <div>
      <h1>{{ __('ui.account.title') }}</h1>
      <p class="subheading">{{ __('ui.account.subtitle') }}</p>
    </div>
  </div>

  <article class="panel settings-panel">
    <h2>{{ __('ui.account.profile') }}</h2>
    <form method="POST" action="{{ route('account.update') }}">
      @csrf
      @method('PATCH')
      <div class="form-grid">
        <label>{{ __('ui.fields.name') }} *
          <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
          <x-field-error field="name" />
        </label>
        <label>{{ __('ui.fields.username') }}
          <input type="text" name="username" value="{{ old('username', $user->username) }}" minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+" autocomplete="username">
          <x-field-error field="username" />
        </label>
        <label>{{ __('ui.fields.email') }} *
          <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
          <x-field-error field="email" />
        </label>
        <label>{{ __('ui.fields.department') }}
          <input type="text" name="department" value="{{ old('department', $user->department) }}" maxlength="255">
          <x-field-error field="department" />
        </label>
        <label>{{ __('ui.fields.role') }}
          <input type="text" value="{{ $user->role->label() }}" disabled>
        </label>
        @if ($user->isTechnician() && $user->manager)
          <label>{{ __('ui.fields.manager') }}
            <input type="text" value="{{ $user->manager->name }}" disabled>
          </label>
        @endif
      </div>
      <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button></div>
    </form>
  </article>

  <article class="panel settings-panel">
    <h2>{{ __('ui.account.change_password') }}</h2>
    <form method="POST" action="{{ route('account.password.update') }}">
      @csrf
      @method('PUT')
      <div class="form-grid">
        <label class="full-field">{{ __('ui.fields.current_password') }} *
          <input type="password" name="current_password" required autocomplete="current-password">
          <x-field-error field="current_password" bag="updatePassword" />
        </label>
        <label>{{ __('ui.fields.new_password') }} *
          <input type="password" name="password" required autocomplete="new-password">
          <x-field-error field="password" bag="updatePassword" />
        </label>
        <label>{{ __('ui.fields.password_confirmation') }} *
          <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
      </div>
      <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.account.change_password') }}</button></div>
    </form>
  </article>

  <article class="panel settings-panel danger-zone">
    <h2>{{ __('ui.account.delete') }}</h2>
    <p class="text-block">{{ __('ui.account.delete_warning') }}</p>
    <x-field-error field="account" bag="deleteAccount" />
    <form method="POST" action="{{ route('account.destroy') }}" data-confirm="{{ __('ui.account.delete_confirm') }}">
      @csrf
      @method('DELETE')
      <div class="form-grid">
        <label>{{ __('ui.fields.current_password') }} *
          <input type="password" name="current_password" required autocomplete="current-password">
          <x-field-error field="current_password" bag="deleteAccount" />
        </label>
      </div>
      <div class="modal-actions"><button type="submit" class="secondary-btn danger">{{ __('ui.account.delete') }}</button></div>
    </form>
  </article>
@endsection
