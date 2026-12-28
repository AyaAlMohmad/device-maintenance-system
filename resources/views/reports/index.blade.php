@extends('layouts.app')

@section('title', __('ui.nav.reports'))

@section('content')
  @php
      $byLabel = fn (string $enum, array $counts): array => collect($counts)
          ->mapWithKeys(fn (int|float $count, string $value): array => [$enum::from($value)->label() => $count])
          ->all();
  @endphp

  <div class="page-heading">
    <div>
      <p class="eyebrow">{{ __('ui.reports.eyebrow') }}</p>
      <h1>{{ __('ui.reports.title') }}</h1>
      <p class="subheading">{{ __('ui.reports.subtitle') }}</p>
      @include('partials.scope-note')
    </div>
    <button type="button" class="primary-btn" data-print>{{ __('ui.actions.print') }}</button>
  </div>

  <form method="GET" action="{{ route('reports.index') }}" class="toolbar filter-bar">
    <select name="department_id">
      <option value="">{{ __('ui.fields.department') }}: {{ __('ui.common.all') }}</option>
      @foreach ($departments as $department)
        <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? null) == $department->id)>{{ $department->name }}</option>
      @endforeach
    </select>
    <label>{{ __('ui.fields.from') }} <input type="date" name="from" value="{{ $filters['from'] }}"></label>
    <label>{{ __('ui.fields.to') }} <input type="date" name="to" value="{{ $filters['to'] }}"></label>
    <button type="submit" class="primary-btn">{{ __('ui.actions.filter') }}</button>
    <a class="secondary-btn" href="{{ route('reports.index') }}">{{ __('ui.actions.reset') }}</a>
  </form>

  <div class="stats-grid">
    <article class="stat-card"><span>{{ __('ui.dashboard.total_devices') }}</span><strong>{{ array_sum($devicesByStatus) }}</strong></article>
    <article class="stat-card"><span>{{ __('ui.reports.completed_maintenances') }}</span><strong>{{ $completedMaintenances }}</strong></article>
    <article class="stat-card"><span>{{ __('ui.reports.completed_calibrations') }}</span><strong>{{ $completedCalibrations }}</strong></article>
    <article class="stat-card"><span>{{ __('ui.reports.cost_total') }}</span><strong>{{ number_format($maintenanceCostTotal, 2) }}</strong></article>
  </div>

  <div class="mini-stats">
    <div><small>{{ __('ui.reports.open_replacements') }}</small><b class="orange-text">{{ $openReplacementReports }}</b></div>
  </div>

  @include('reports._readiness', ['title' => __('ui.reports.readiness_by_department'), 'label' => __('ui.fields.department'), 'rows' => $readinessByDepartment])
  @include('reports._readiness', ['title' => __('ui.reports.readiness_by_lab'), 'label' => __('ui.fields.lab'), 'rows' => $readinessByLab])

  <div class="dashboard-grid">
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.devices_by_status') }}</h2></div>
      <x-report-bars :items="$byLabel(App\Enums\DeviceStatus::class, $devicesByStatus)" />
    </article>
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.faults_by_severity') }}</h2></div>
      <x-report-bars :items="$byLabel(App\Enums\FaultSeverity::class, $faultsBySeverity)" />
    </article>
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.faults_by_type') }}</h2></div>
      <x-report-bars :items="$faultsByType" />
    </article>
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.calibrations_by_result') }}</h2></div>
      <x-report-bars :items="$byLabel(App\Enums\CalibrationResult::class, $calibrationsByResult)" />
    </article>
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.cost_by_type') }}</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>{{ __('ui.fields.type') }}</th><th>{{ __('ui.fields.cost') }}</th></tr></thead>
          <tbody>
            @foreach ($maintenanceCostByType as $type => $cost)
              <tr><td>{{ App\Enums\MaintenanceType::from($type)->label() }}</td><td>{{ number_format($cost, 2) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </article>
    <article class="panel">
      <div class="panel-heading"><h2>{{ __('ui.reports.cost_by_month') }}</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>{{ __('ui.reports.month') }}</th><th>{{ __('ui.fields.cost') }}</th></tr></thead>
          <tbody>
            @forelse ($maintenanceCostByMonth as $month => $cost)
              <tr><td>{{ $month }}</td><td>{{ number_format($cost, 2) }}</td></tr>
            @empty
              <tr><td colspan="2">{{ __('ui.common.empty') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </article>
  </div>

  <article class="panel table-panel">
    <div class="panel-heading"><h2>{{ __('ui.reports.most_faulty') }}</h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>{{ __('ui.fields.device') }}</th><th>{{ __('ui.fields.lab') }}</th><th>{{ __('ui.fields.faults_count') }}</th></tr></thead>
        <tbody>
          @forelse ($mostFaultyDevices as $device)
            <tr>
              <td><a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a></td>
              <td>{{ $device->lab->name }}</td>
              <td>{{ $device->faults_count }}</td>
            </tr>
          @empty
            <tr><td colspan="3">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="panel table-panel" id="lifecycle">
    <div class="panel-heading"><h2>{{ __('ui.reports.nearing_end') }}</h2></div>
    @include('devices._lifetime-table', ['devices' => $devicesNearingEndOfLife])
  </article>
@endsection
