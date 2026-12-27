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
  <div class="auth-shell">
    <aside class="auth-aside">
      <div class="auth-brand">
        <div class="brand-mark">IT</div>
        <div><strong>{{ $instituteName }}</strong><small>{{ __('ui.app.name') }}</small></div>
      </div>
      <div class="auth-pitch">
        <p class="auth-tagline">{{ __('ui.auth.tagline') }}</p>
        <ul class="auth-features">
          <li><span>▣</span>{{ __('ui.auth.feature_devices') }}</li>
          <li><span>⚠</span>{{ __('ui.auth.feature_faults') }}</li>
          <li><span>◎</span>{{ __('ui.auth.feature_maintenance') }}</li>
        </ul>
      </div>
      @if ($contactEmail || $contactPhone)
        <div class="auth-contact auth-contact-aside">
          <strong>{{ __('ui.auth.contact_us') }}</strong>
          @if ($contactEmail)
            <span>{{ __('ui.fields.email') }}: <a href="mailto:{{ $contactEmail }}" dir="ltr">{{ $contactEmail }}</a></span>
          @endif
          @if ($contactPhone)
            <span>{{ __('ui.fields.phone') }}: <a href="tel:{{ str_replace(' ', '', $contactPhone) }}" dir="ltr">{{ $contactPhone }}</a></span>
          @endif
        </div>
      @endif
      <div class="auth-foot">© {{ $instituteName }}</div>
    </aside>

    <main class="auth-main">
      <div class="auth-locale">@include('partials.locale-switch')</div>
      <article class="auth-card">
        @include('partials.flash')
        @yield('content')
      </article>
      @if ($contactEmail || $contactPhone)
        <div class="auth-contact-mobile">
          <strong>{{ __('ui.auth.contact_us') }}</strong>
          @if ($contactEmail)
            <a href="mailto:{{ $contactEmail }}" dir="ltr">{{ $contactEmail }}</a>
          @endif
          @if ($contactPhone)
            <a href="tel:{{ str_replace(' ', '', $contactPhone) }}" dir="ltr">{{ $contactPhone }}</a>
          @endif
        </div>
      @endif
    </main>
  </div>

  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>

</html>
