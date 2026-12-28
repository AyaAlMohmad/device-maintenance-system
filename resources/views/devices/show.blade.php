@extends('layouts.app')

@section('title', $device->name)

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ $device->name }}</h1>
      <p class="subheading">{{ $device->serial_number }}</p>
    </div>
    <div class="actions">
      @can('create', App\Models\Fault::class)
        <a class="primary-btn" href="{{ route('faults.create', ['device_id' => $device->id]) }}">{{ __('ui.devices.report_fault') }}</a>
      @endcan
      @can('create', App\Models\Maintenance::class)
        <a class="primary-btn" href="{{ route('maintenances.create', ['device_id' => $device->id]) }}">{{ __('ui.devices.schedule') }}</a>
      @endcan
      @can('update', $device)
        <a class="secondary-btn" href="{{ route('devices.edit', $device) }}">{{ __('ui.actions.edit') }}</a>
      @endcan
      @can('delete', $device)
        <x-delete-button :action="route('devices.destroy', $device)" />
      @endcan
    </div>
  </div>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.common.details') }}</h2>
      <x-badge :value="$device->status" />
    </div>
    <dl class="details">
      <div><dt>{{ __('ui.fields.type') }}</dt><dd>{{ $device->type->label() }}</dd></div>
      <div><dt>{{ __('ui.fields.lab') }}</dt><dd>@can('view', $device->lab)<a href="{{ route('labs.show', $device->lab) }}">{{ $device->lab->name }}</a>@else{{ $device->lab->name }}@endcan</dd></div>
      <div><dt>{{ __('ui.fields.department') }}</dt><dd>{{ $device->lab->department?->name ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.location_in_lab') }}</dt><dd>{{ $device->location ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.supervisor') }}</dt><dd>{{ $device->lab->supervisor?->name ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.brand') }}</dt><dd>{{ $device->brand ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.model') }}</dt><dd>{{ $device->model ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.specifications') }}</dt><dd>{{ $device->specifications ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.notes') }}</dt><dd>{{ $device->notes ?? __('ui.common.none') }}</dd></div>
    </dl>
  </article>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.devices.lifetime') }}</h2>
    </div>
    <dl class="details">
      <div><dt>{{ __('ui.fields.purchase_date') }}</dt><dd>{{ $device->purchase_date?->toDateString() ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.in_service_date') }}</dt><dd>{{ $device->in_service_date?->toDateString() ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.expected_lifetime_years') }}</dt><dd>{{ $device->expected_lifetime_years ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.retires_on') }}</dt><dd>{{ $device->retires_on?->toDateString() ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.remaining_life') }}</dt><dd><x-lifetime :device="$device" /></dd></div>
    </dl>
  </article>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.devices.warranty') }}</h2>
      @if ($device->warrantyStatus())
        <x-badge :value="$device->warrantyStatus()" />
      @endif
    </div>
    <dl class="details">
      <div><dt>{{ __('ui.fields.warranty_expires_on') }}</dt><dd>{{ $device->warranty_expires_on?->toDateString() ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.warranty_info') }}</dt><dd>{{ $device->warranty_info ?? __('ui.common.none') }}</dd></div>
    </dl>
  </article>

  <article class="panel table-panel">
    <div class="panel-heading">
      <h2>{{ __('ui.devices.faults') }}</h2>
    </div>
    @include('faults._table', ['faults' => $faults, 'hideDevice' => true])
  </article>

  <article class="panel table-panel">
    <div class="panel-heading">
      <h2>{{ __('ui.devices.maintenances') }}</h2>
    </div>
    @include('maintenances._table', ['maintenances' => $maintenances, 'hideDevice' => true])
  </article>
@endsection
