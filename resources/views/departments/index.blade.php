@extends('layouts.app')

@section('title', __('ui.nav.departments'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.departments.title') }}</h1>
      <p class="subheading">{{ __('ui.departments.subtitle') }}</p>
    </div>
    @can('create', App\Models\Department::class)
      <a class="primary-btn" href="{{ route('departments.create') }}">＋ {{ __('ui.departments.create') }}</a>
    @endcan
  </div>

  <article class="panel table-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.name') }}</th>
            <th>{{ __('ui.fields.description') }}</th>
            <th>{{ __('ui.fields.labs_count') }}</th>
            <th>{{ __('ui.common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($departments as $department)
            <tr>
              <td>{{ $department->name }}</td>
              <td>{{ $department->description ?? __('ui.common.none') }}</td>
              <td>{{ $department->labs_count }}</td>
              <td>
                <div class="actions">
                  @can('update', $department)
                    <a class="secondary-btn" href="{{ route('departments.edit', $department) }}">{{ __('ui.actions.edit') }}</a>
                  @endcan
                  @can('delete', $department)
                    <x-delete-button :action="route('departments.destroy', $department)" />
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="4">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $departments->links('partials.pagination') }}
  </article>
@endsection
