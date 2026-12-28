@extends('layouts.app')

@section('title', __('ui.nav.labs'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.labs.title') }}</h1>
      <p class="subheading">{{ __('ui.labs.subtitle') }}</p>
    </div>
    @can('create', App\Models\Lab::class)
      <a class="primary-btn" href="{{ route('labs.create') }}">＋ {{ __('ui.labs.create') }}</a>
    @endcan
  </div>

  <article class="panel table-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.name') }}</th>
            <th>{{ __('ui.fields.department') }}</th>
            <th>{{ __('ui.fields.location') }}</th>
            <th>{{ __('ui.fields.supervisor') }}</th>
            <th>{{ __('ui.fields.devices_count') }}</th>
            <th>{{ __('ui.fields.technicians_count') }}</th>
            <th>{{ __('ui.common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($labs as $lab)
            <tr>
              <td><a href="{{ route('labs.show', $lab) }}">{{ $lab->name }}</a></td>
              <td>{{ $lab->department?->name ?? __('ui.common.none') }}</td>
              <td>{{ $lab->location ?? __('ui.common.none') }}</td>
              <td>{{ $lab->supervisor?->name ?? __('ui.common.none') }}</td>
              <td>{{ $lab->devices_count }}</td>
              <td>{{ $lab->technicians_count }}</td>
              <td>
                <div class="actions">
                  <a class="secondary-btn" href="{{ route('labs.show', $lab) }}">{{ __('ui.actions.view') }}</a>
                  @can('update', $lab)
                    <a class="secondary-btn" href="{{ route('labs.edit', $lab) }}">{{ __('ui.actions.edit') }}</a>
                  @endcan
                  @can('delete', $lab)
                    <x-delete-button :action="route('labs.destroy', $lab)" />
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    {{ $labs->links('partials.pagination') }}
  </article>
@endsection
