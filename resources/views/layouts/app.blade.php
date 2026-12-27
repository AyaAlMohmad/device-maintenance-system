<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title') | {{ $instituteName }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>

<body>
  <div class="app-shell">
    @include('layouts.sidebar')

    <main class="main-area">
      <header class="topbar">
        <div class="topbar-start">
          <button type="button" class="icon-btn menu-toggle" id="menuToggle" aria-label="{{ __('ui.nav.open_menu') }}">☰</button>
          <div class="breadcrumb"><span>{{ __('ui.app.name') }}</span><b>/</b><strong>@yield('title')</strong></div>
        </div>
        <div class="topbar-actions">
          @include('partials.locale-switch')
          <a class="icon-btn notification-btn" href="{{ route('notifications.index') }}" aria-label="{{ __('ui.nav.notifications') }}">♧@if ($unreadCount)<span class="count-badge">{{ $unreadCount }}</span>@endif</a>
          <details class="user-dropdown" data-dropdown>
            <summary class="user-menu">
              <div class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
              <div class="user-meta"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role->label() }}</small></div>
              <span class="chevron">⌄</span>
            </summary>
            <div class="dropdown-menu">
              <a href="{{ route('account.edit') }}">{{ __('ui.nav.my_account') }}</a>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-danger">{{ __('ui.nav.logout') }}</button>
              </form>
            </div>
          </details>
        </div>
      </header>

      <div class="content-wrap">
        @include('partials.flash')
        @yield('content')
      </div>
    </main>
  </div>

  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>

</html>
