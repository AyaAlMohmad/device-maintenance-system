@extends('layouts.app')

@section('title', __('ui.nav.users'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.users.title') }}</h1>
      <p class="subheading">{{ __('ui.users.subtitle') }}</p>
    </div>
    @can('create', App\Models\User::class)
      <a class="primary-btn" href="{{ route('users.create') }}">＋ {{ __('ui.users.create') }}</a>
    @endcan
  </div>

  <form method="GET" action="{{ route('users.index') }}" class="toolbar filter-bar">
    <select name="role">
      <option value="">{{ __('ui.fields.role') }}: {{ __('ui.common.all') }}</option>
      @foreach ($roles as $value => $label)
        <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <button type="submit" class="primary-btn">{{ __('ui.actions.filter') }}</button>
    <a class="secondary-btn" href="{{ route('users.index') }}">{{ __('ui.actions.reset') }}</a>
  </form>

  <article class="panel table-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.name') }}</th>
            <th>{{ __('ui.fields.username') }}</th>
            <th>{{ __('ui.fields.email') }}</th>
            <th>{{ __('ui.fields.role') }}</th>
            <th>{{ __('ui.fields.department') }}</th>
            <th>{{ __('ui.fields.manager') }}</th>
            <th>{{ __('ui.fields.status') }}</th>
            <th>{{ __('ui.common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $user)
            <tr>
              <td>{{ $user->name }}</td>
              <td>{{ $user->username ?? __('ui.common.none') }}</td>
              <td>{{ $user->email }}</td>
              <td><x-badge :value="$user->role" /></td>
              <td>{{ $user->department ?? __('ui.common.none') }}</td>
              <td>{{ $user->manager?->name ?? __('ui.common.none') }}</td>
              <td><span @class(['badge', 'success' => $user->is_active, 'normal' => ! $user->is_active])>{{ __($user->is_active ? 'ui.users.active' : 'ui.users.suspended') }}</span></td>
              <td>
                <div class="actions">
                  @can('update', $user)
                    <a class="secondary-btn" href="{{ route('users.edit', $user) }}">{{ __('ui.actions.edit') }}</a>
                  @endcan
                  @can('delete', $user)
                    <x-delete-button :action="route('users.destroy', $user)" />
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $users->links('partials.pagination') }}
  </article>
@endsection
