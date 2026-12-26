@extends('layouts.app')

@section('title', __('ui.nav.fault_types'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.fault_types.title') }}</h1>
      <p class="subheading">{{ __('ui.fault_types.subtitle') }}</p>
    </div>
    @can('create', App\Models\FaultType::class)
      <a class="primary-btn" href="{{ route('fault-types.create') }}">＋ {{ __('ui.fault_types.create') }}</a>
    @endcan
  </div>

  <article class="panel table-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.name') }}</th>
            <th>{{ __('ui.fields.description') }}</th>
            <th>{{ __('ui.fields.faults_count') }}</th>
            <th>{{ __('ui.common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($faultTypes as $faultType)
            <tr>
              <td>{{ $faultType->name }}</td>
              <td>{{ $faultType->description ?? __('ui.common.none') }}</td>
              <td>{{ $faultType->faults_count }}</td>
              <td>
                <div class="actions">
                  @can('update', $faultType)
                    <a class="secondary-btn" href="{{ route('fault-types.edit', $faultType) }}">{{ __('ui.actions.edit') }}</a>
                  @endcan
                  @can('delete', $faultType)
                    <x-delete-button :action="route('fault-types.destroy', $faultType)" />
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
    {{ $faultTypes->links('partials.pagination') }}
  </article>
@endsection
