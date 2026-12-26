@extends('layouts.app')

@section('title', __('ui.nav.dashboard'))

@section('content')
  @php
      $byStatus = $stats['devices_by_status'];
      $total = max(1, $stats['devices']);
      $segments = [
          'working' => '#219b72',
          'under_maintenance' => '#3478d4',
          'faulty' => '#e6a13e',
          'out_of_service' => '#dc6666',
      ];
      $legendClasses = ['working' => 'lg-green', 'under_maintenance' => 'lg-blue', 'faulty' => 'lg-orange', 'out_of_service' => 'lg-red'];
      $start = 0;
      $gradient = [];
      foreach ($segments as $status => $color) {
          $end = $start + $byStatus[$status] / $total * 100;
          $gradient[] = "{$color} {$start}% {$end}%";
          $start = $end;
      }
      $gradient[] = "#edf1f6 {$start}% 100%";
  @endphp

  <div class="page-heading">
    <div>
      <p class="eyebrow">{{ __('ui.dashboard.eyebrow') }}</p>
      <h1>{{ __('ui.dashboard.title') }}</h1>
      <p class="subheading">{{ __('ui.dashboard.subtitle') }}</p>
      @include('partials.scope-note')
    </div>
    <div class="date-chip">{{ now(App\Models\Setting::values()['timezone'])->translatedFormat('l j F Y') }}</div>
  </div>

  <div class="stats-grid">
    <article class="stat-card">
      <div class="stat-top"><span>{{ __('ui.dashboard.total_devices') }}</span><span class="stat-icon blue">▣</span></div>
      <strong>{{ $stats['devices'] }}</strong>
      <small>{{ __('ui.dashboard.in_labs', ['count' => $stats['labs']]) }}</small>
    </article>
    <article class="stat-card">
      <div class="stat-top"><span>{{ __('ui.dashboard.working_devices') }}</span><span class="stat-icon green">✓</span></div>
      <strong>{{ $byStatus['working'] }}</strong>
      <small>{{ __('ui.dashboard.good_condition') }}</small>
    </article>
    <article class="stat-card">
      <div class="stat-top"><span>{{ __('ui.dashboard.open_faults') }}</span><span class="stat-icon orange">⚠</span></div>
      <strong>{{ $stats['open_faults'] }}</strong>
      <small><em class="dot orange-dot"></em> {{ __('ui.dashboard.need_follow_up') }}</small>
    </article>
    <article class="stat-card">
      <div class="stat-top"><span>{{ __('ui.dashboard.upcoming') }}</span><span class="stat-icon purple">◷</span></div>
      <strong>{{ $stats['upcoming_maintenances'] }}</strong>
      <small>{{ __('ui.dashboard.upcoming_hint', ['count' => $stats['upcoming_calibrations']]) }}</small>
    </article>
  </div>

  <div class="mini-stats">
    <div><small>{{ __('ui.dashboard.overdue') }}</small><b class="red-text">{{ $stats['overdue_maintenances'] }}</b></div>
    <div><small>{{ __('ui.dashboard.nearing_end') }}</small><b class="orange-text">{{ $stats['devices_nearing_end_of_life'] }}</b></div>
    <div><small>{{ __('ui.nav.labs') }}</small><b>{{ $stats['labs'] }}</b></div>
    <div><small>{{ __('ui.nav.notifications') }}</small><b class="blue-text">{{ $unreadNotificationsCount }}</b></div>
  </div>

  <div class="dashboard-grid">
    <article class="panel status-panel">
      <div class="panel-heading">
        <div>
          <h2>{{ __('ui.dashboard.status_distribution') }}</h2>
          <p>{{ __('ui.dashboard.status_distribution_hint') }}</p>
        </div>
      </div>
      <div class="status-content">
        <div class="donut" style="background: conic-gradient({{ implode(', ', $gradient) }})">
          <div><b>{{ $stats['devices'] }}</b><small>{{ __('ui.dashboard.device_unit') }}</small></div>
        </div>
        <div class="legend">
          @foreach ($legendClasses as $status => $class)
            <div><i class="legend-dot {{ $class }}"></i><span>{{ App\Enums\DeviceStatus::from($status)->label() }}</span><b>{{ $byStatus[$status] }}</b></div>
          @endforeach
        </div>
      </div>
    </article>

    <article class="panel">
      <div class="panel-heading">
        <div>
          <h2>{{ __('ui.dashboard.upcoming_alerts') }}</h2>
          <p>{{ __('ui.dashboard.upcoming_alerts_hint') }}</p>
        </div>
        <a class="text-btn" href="{{ route('maintenances.index', ['status' => 'scheduled']) }}">{{ __('ui.actions.view_all') }}</a>
      </div>
      <div class="alert-list">
        @forelse ($upcomingMaintenances as $maintenance)
          <div class="alert-item">
            <span class="alert-symbol blue-bg">◷</span>
            <div>
              <b><a href="{{ route('maintenances.show', $maintenance) }}">{{ $maintenance->title }}</a></b>
              <small>{{ $maintenance->device->name }} · {{ $maintenance->device->lab->name }} · {{ $maintenance->scheduled_date->toDateString() }}</small>
            </div>
            <span class="priority">{{ $maintenance->type->label() }}</span>
          </div>
        @empty
          <p class="note">{{ __('ui.common.empty') }}</p>
        @endforelse
      </div>
    </article>
  </div>

  @if ($overdueMaintenances->isNotEmpty())
    <article class="panel">
      <div class="panel-heading">
        <h2>{{ __('ui.dashboard.overdue_list') }}</h2>
        <a class="text-btn" href="{{ route('maintenances.index', ['overdue' => 1]) }}">{{ __('ui.actions.view_all') }}</a>
      </div>
      <div class="alert-list">
        @foreach ($overdueMaintenances as $maintenance)
          <div class="alert-item">
            <span class="alert-symbol orange-bg">⚠</span>
            <div>
              <b><a href="{{ route('maintenances.show', $maintenance) }}">{{ $maintenance->title }}</a></b>
              <small>{{ $maintenance->device->name }} · {{ $maintenance->device->lab->name }} · {{ $maintenance->scheduled_date->toDateString() }}</small>
            </div>
            <span class="badge danger">{{ __('ui.maintenances.overdue') }}</span>
          </div>
        @endforeach
      </div>
    </article>
  @endif

  @if ($assignedFaults->isNotEmpty())
    <article class="panel table-panel">
      <div class="panel-heading">
        <h2>{{ __('ui.dashboard.assigned_faults') }}</h2>
      </div>
      @include('faults._table', ['faults' => $assignedFaults])
    </article>
  @endif

  <article class="panel table-panel">
    <div class="panel-heading">
      <div>
        <h2>{{ __('ui.dashboard.recent_devices') }}</h2>
        <p>{{ __('ui.dashboard.recent_devices_hint') }}</p>
      </div>
      <a class="text-btn" href="{{ route('devices.index') }}">{{ __('ui.dashboard.all_devices') }}</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>{{ __('ui.fields.serial_number') }}</th>
            <th>{{ __('ui.fields.name') }}</th>
            <th>{{ __('ui.fields.lab') }}</th>
            <th>{{ __('ui.fields.status') }}</th>
            <th>{{ __('ui.fields.added_at') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentDevices as $device)
            <tr>
              <td>{{ $device->serial_number }}</td>
              <td><a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a></td>
              <td>{{ $device->lab->name }}</td>
              <td><x-badge :value="$device->status" /></td>
              <td><x-datetime :value="$device->created_at" format="Y-m-d" /></td>
            </tr>
          @empty
            <tr><td colspan="5">{{ __('ui.common.empty') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="panel table-panel">
    <div class="panel-heading">
      <h2>{{ __('ui.dashboard.recent_faults') }}</h2>
      <a class="text-btn" href="{{ route('faults.index') }}">{{ __('ui.actions.view_all') }}</a>
    </div>
    @include('faults._table', ['faults' => $recentFaults])
  </article>

  @if ($devicesNearingEndOfLife->isNotEmpty())
    <article class="panel table-panel">
      <div class="panel-heading">
        <h2>{{ __('ui.dashboard.nearing_end') }}</h2>
      </div>
      @include('devices._lifetime-table', ['devices' => $devicesNearingEndOfLife])
    </article>
  @endif
@endsection
