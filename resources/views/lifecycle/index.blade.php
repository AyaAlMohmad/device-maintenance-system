@extends('layouts.app')

@section('title', __('ui.nav.lifecycle'))

@section('content')
  <div class="page-heading">
    <div>
      <p class="eyebrow">{{ __('ui.lifecycle.eyebrow') }}</p>
      <h1>{{ __('ui.lifecycle.title') }}</h1>
      <p class="subheading">{{ __('ui.lifecycle.subtitle') }}</p>
    </div>
  </div>

  <article class="panel table-panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.device') }}</th>
            <th>{{ __('ui.lifecycle.start_year') }}</th>
            <th>{{ __('ui.lifecycle.expected_years') }}</th>
            <th>{{ __('ui.lifecycle.used_years') }}</th>
            <th>{{ __('ui.fields.remaining_life') }}</th>
            <th>{{ __('ui.lifecycle.indicator') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($devices as $device)
            <tr>
              <td><a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a> <x-task-badge :device="$device" /><br><small>{{ $device->lab->name }}</small></td>
              <td>{{ $device->lifetimeStartDate()?->year ?? __('ui.common.none') }}</td>
              <td>{{ $device->expected_lifetime_years ?? __('ui.common.none') }}</td>
              <td>{{ $device->usedLifetimeYears() ?? __('ui.common.none') }}</td>
              <td><x-lifetime :device="$device" :bar="false" /></td>
              <td><x-lifetime :device="$device" :text="false" /></td>
            </tr>
          @empty
            <tr><td colspan="6">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="note">{{ __('ui.lifecycle.note') }}</p>
    {{ $devices->links('partials.pagination') }}
  </article>
@endsection
