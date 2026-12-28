@extends('layouts.app')

@section('title', __('ui.nav.faults'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.faults.title') }}</h1>
      <p class="subheading">{{ __('ui.faults.subtitle') }}</p>
    </div>
    @can('create', App\Models\Fault::class)
      <a class="primary-btn" href="{{ route('faults.create') }}">＋ {{ __('ui.faults.create') }}</a>
    @endcan
  </div>

  <div class="mini-stats mini-stats-5">
    <div><small>{{ __('ui.faults.total') }}</small><b>{{ $stats['total'] }}</b></div>
    @foreach (['pending' => 'orange-text', 'in_progress' => 'blue-text', 'resolved' => 'green-text', 'unrepairable' => 'red-text'] as $status => $color)
      <div><small>{{ App\Enums\FaultStatus::from($status)->label() }}</small><b class="{{ $color }}">{{ $stats[$status] }}</b></div>
    @endforeach
  </div>

  <form method="GET" action="{{ route('faults.index') }}" class="toolbar filter-bar">
    <select name="device_id">
      <option value="">{{ __('ui.fields.device') }}: {{ __('ui.common.all') }}</option>
      @foreach ($devices as $device)
        <option value="{{ $device->id }}" @selected(($filters['device_id'] ?? '') == $device->id)>{{ $device->name }} — {{ $device->serial_number }}</option>
      @endforeach
    </select>
    <select name="status">
      <option value="">{{ __('ui.fields.status') }}: {{ __('ui.common.all') }}</option>
      @foreach ($statuses as $value => $label)
        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="report_type">
      <option value="">{{ __('ui.fields.report_type') }}: {{ __('ui.common.all') }}</option>
      @foreach ($reportTypes as $value => $label)
        <option value="{{ $value }}" @selected(($filters['report_type'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="severity">
      <option value="">{{ __('ui.fields.severity') }}: {{ __('ui.common.all') }}</option>
      @foreach ($severities as $value => $label)
        <option value="{{ $value }}" @selected(($filters['severity'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="fault_type_id">
      <option value="">{{ __('ui.fields.fault_type') }}: {{ __('ui.common.all') }}</option>
      @foreach ($faultTypes as $faultType)
        <option value="{{ $faultType->id }}" @selected(($filters['fault_type_id'] ?? '') == $faultType->id)>{{ $faultType->name }}</option>
      @endforeach
    </select>
    <select name="assigned_to">
      <option value="">{{ __('ui.fields.technician') }}: {{ __('ui.common.all') }}</option>
      @foreach ($technicians as $technician)
        <option value="{{ $technician->id }}" @selected(($filters['assigned_to'] ?? '') == $technician->id)>{{ $technician->name }}</option>
      @endforeach
    </select>
    <button type="submit" class="primary-btn">{{ __('ui.actions.filter') }}</button>
    <a class="secondary-btn" href="{{ route('faults.index') }}">{{ __('ui.actions.reset') }}</a>
  </form>

  <article class="panel table-panel">
    @include('faults._table')
    {{ $faults->links('partials.pagination') }}
  </article>
@endsection
