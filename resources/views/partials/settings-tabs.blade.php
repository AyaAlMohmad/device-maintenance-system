@can('update', App\Models\Setting::class)
  <nav class="tabs">
    <a @class(['active' => request()->routeIs('account.*')]) href="{{ route('account.edit') }}">{{ __('ui.account.title') }}</a>
    <a @class(['active' => request()->routeIs('settings.*')]) href="{{ route('settings.edit') }}">{{ __('ui.nav.system_settings') }}</a>
  </nav>
@endcan
