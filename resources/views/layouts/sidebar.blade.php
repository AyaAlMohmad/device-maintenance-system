@php
    $maintenanceType = request()->routeIs('maintenances.index') ? request()->query('type') : null;
@endphp
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <div class="brand-mark">IT</div>
    <div><strong>{{ $instituteName }}</strong><small>{{ __('ui.app.name') }}</small></div>
  </div>
  <div class="side-label">{{ __('ui.nav.main') }}</div>
  <nav class="nav-menu" aria-label="{{ __('ui.nav.main') }}">
    <a @class(['nav-link', 'active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}"><span class="nav-icon">▦</span>{{ __('ui.nav.dashboard') }}</a>
    @can('viewAny', App\Models\Device::class)
      <a @class(['nav-link', 'active' => request()->routeIs('devices.*')]) href="{{ route('devices.index') }}"><span class="nav-icon">▣</span>{{ __('ui.nav.devices') }}</a>
    @endcan
    @can('viewAny', App\Models\Fault::class)
      <a @class(['nav-link', 'active' => request()->routeIs('faults.*')]) href="{{ route('faults.index') }}"><span class="nav-icon">⚠</span>{{ __('ui.nav.faults') }}</a>
    @endcan
    @can('viewAny', App\Models\Maintenance::class)
      <a @class(['nav-link', 'active' => request()->routeIs('maintenances.*') && ! in_array($maintenanceType, ['calibration', 'preventive'], true)]) href="{{ route('maintenances.index') }}"><span class="nav-icon">🔧</span>{{ __('ui.nav.maintenances') }}</a>
      <a @class(['nav-link', 'active' => $maintenanceType === 'calibration']) href="{{ route('maintenances.index', ['type' => 'calibration']) }}"><span class="nav-icon">◎</span>{{ __('ui.nav.calibration') }}</a>
      <a @class(['nav-link', 'active' => $maintenanceType === 'preventive']) href="{{ route('maintenances.index', ['type' => 'preventive', 'status' => 'scheduled']) }}"><span class="nav-icon">◷</span>{{ __('ui.nav.periodic') }}</a>
    @endcan
    @can('viewAny', App\Models\Device::class)
      <a @class(['nav-link', 'active' => request()->routeIs('lifecycle.*')]) href="{{ route('lifecycle.index') }}"><span class="nav-icon">◴</span>{{ __('ui.nav.lifecycle') }}</a>
    @endcan
    @can('viewReports', App\Models\Maintenance::class)
      <a @class(['nav-link', 'active' => request()->routeIs('reports.*')]) href="{{ route('reports.index') }}"><span class="nav-icon">▤</span>{{ __('ui.nav.reports') }}</a>
    @endcan
    <div class="side-label side-label-spaced">{{ __('ui.nav.management') }}</div>
    @can('viewAny', App\Models\Department::class)
      <a @class(['nav-link', 'active' => request()->routeIs('departments.*')]) href="{{ route('departments.index') }}"><span class="nav-icon">▥</span>{{ __('ui.nav.departments') }}</a>
    @endcan
    @can('viewAny', App\Models\Lab::class)
      <a @class(['nav-link', 'active' => request()->routeIs('labs.*')]) href="{{ route('labs.index') }}"><span class="nav-icon">⌂</span>{{ __('ui.nav.labs') }}</a>
    @endcan
    @can('viewAny', App\Models\FaultType::class)
      <a @class(['nav-link', 'active' => request()->routeIs('fault-types.*')]) href="{{ route('fault-types.index') }}"><span class="nav-icon">≡</span>{{ __('ui.nav.fault_types') }}</a>
    @endcan
    @can('viewAny', App\Models\User::class)
      <a @class(['nav-link', 'active' => request()->routeIs('users.*')]) href="{{ route('users.index') }}"><span class="nav-icon">♙</span>{{ __('ui.nav.users') }}</a>
    @endcan
    <a @class(['nav-link', 'active' => request()->routeIs('account.*', 'settings.*')]) href="{{ route('account.edit') }}"><span class="nav-icon">⚙</span>{{ __('ui.nav.settings') }}</a>
    <a @class(['nav-link', 'active' => request()->routeIs('notifications.*')]) href="{{ route('notifications.index') }}"><span class="nav-icon">♧</span>{{ __('ui.nav.notifications') }}</a>
  </nav>
  <div class="sidebar-bottom">
    <div class="sidebar-foot">© {{ $instituteName }}</div>
  </div>
</aside>
