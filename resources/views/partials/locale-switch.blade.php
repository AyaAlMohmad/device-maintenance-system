<div class="locale-switch" role="group" aria-label="Language">
  <a href="{{ route('locale.switch', 'ar') }}" @class(['active' => app()->getLocale() === 'ar']) lang="ar" hreflang="ar">العربية</a>
  <a href="{{ route('locale.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en']) lang="en" hreflang="en">English</a>
</div>
