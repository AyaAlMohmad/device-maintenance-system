<div class="locale-switch" role="group" aria-label="Language">
  <a href="{{ route('locale.switch', 'ar') }}" @class(['active' => app()->getLocale() === 'ar']) lang="ar" hreflang="ar" title="العربية"><span class="ls-full">العربية</span><span class="ls-short">ع</span></a>
  <a href="{{ route('locale.switch', 'en') }}" @class(['active' => app()->getLocale() === 'en']) lang="en" hreflang="en" title="English"><span class="ls-full">English</span><span class="ls-short">EN</span></a>
</div>
