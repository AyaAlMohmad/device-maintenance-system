@extends('layouts.app')

@php
    $title = match ($filters['type'] ?? null) {
        'calibration' => __('ui.maintenances.calibration_title'),
        'preventive' => __('ui.maintenances.periodic_title'),
        default => __('ui.maintenances.title'),
    };
@endphp

@section('title', $title)

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ $title }}</h1>
      <p class="subheading">{{ __('ui.maintenances.subtitle') }}</p>
    </div>
    @can('create', App\Models\Maintenance::class)
      <a class="primary-btn" href="{{ route('maintenances.create') }}">＋ {{ __('ui.maintenances.create') }}</a>
    @endcan
  </div>

  @if ($calibrationStats)
    <div class="mini-stats">
      <div><small>{{ __('ui.calibration.required') }}</small><b>{{ $calibrationStats['required'] }}</b></div>
      <div><small>{{ __('ui.calibration.valid') }}</small><b class="green-text">{{ $calibrationStats['valid'] }}</b></div>
      <div><small>{{ __('ui.calibration.due_soon') }}</small><b class="orange-text">{{ $calibrationStats['due_soon'] }}</b></div>
      <div><small>{{ __('ui.calibration.overdue') }}</small><b class="red-text">{{ $calibrationStats['overdue'] }}</b></div>
    </div>
  @else
    <div class="mini-stats">
      <div><small>{{ __('ui.maintenances.total') }}</small><b>{{ $stats['total'] }}</b></div>
      <div><small>{{ __('ui.maintenances.this_month') }}</small><b class="blue-text">{{ $stats['this_month'] }}</b></div>
      <div><small>{{ __('ui.maintenances.in_progress') }}</small><b class="orange-text">{{ $stats['in_progress'] }}</b></div>
      <div><small>{{ __('ui.maintenances.completed') }}</small><b class="green-text">{{ $stats['completed'] }}</b></div>
    </div>
  @endif

  <form method="GET" action="{{ route('maintenances.index') }}" class="toolbar filter-bar">
    <select name="device_id">
      <option value="">{{ __('ui.fields.device') }}: {{ __('ui.common.all') }}</option>
      @foreach ($devices as $device)
        <option value="{{ $device->id }}" @selected(($filters['device_id'] ?? '') == $device->id)>{{ $device->name }} — {{ $device->serial_number }}</option>
      @endforeach
    </select>
    <select name="type">
      <option value="">{{ __('ui.fields.type') }}: {{ __('ui.common.all') }}</option>
      @foreach ($types as $value => $label)
        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="status">
      <option value="">{{ __('ui.fields.status') }}: {{ __('ui.common.all') }}</option>
      @foreach ($statuses as $value => $label)
        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="technician_id">
      <option value="">{{ __('ui.fields.technician') }}: {{ __('ui.common.all') }}</option>
      @foreach ($technicians as $technician)
        <option value="{{ $technician->id }}" @selected(($filters['technician_id'] ?? '') == $technician->id)>{{ $technician->name }}</option>
      @endforeach
    </select>
    <label><input type="checkbox" name="overdue" value="1" @checked($filters['overdue'] ?? false)> {{ __('ui.maintenances.overdue_only') }}</label>
    <button type="submit" class="primary-btn">{{ __('ui.actions.filter') }}</button>
    <a class="secondary-btn" href="{{ route('maintenances.index') }}">{{ __('ui.actions.reset') }}</a>
  </form>

  @if ($calibrationRows !== null)
    @include('maintenances._calibrations')
  @endif

  @if ($schedule !== null)
    @include('maintenances._schedule')
  @endif

  <article class="panel table-panel">
    @include('maintenances._table')
    {{ $maintenances->links('partials.pagination') }}
  </article>
@endsection
