@php
  $currentLocale = app()->getLocale();
  $locales = config('hotel.locales', ['en' => 'English', 'sw' => 'Kiswahili']);
  $localeShort = strtoupper($currentLocale);
@endphp

<li class="dropdown hotel-chrome-dropdown">
  <a class="app-nav__item hotel-chrome-toggle" href="#" data-toggle="dropdown" aria-label="{{ __('Language') }}: {{ $localeShort }}">
    <i class="fa fa-globe" aria-hidden="true"></i>
    <span class="hotel-chrome-toggle__text d-none d-md-inline">{{ $localeShort }}</span>
  </a>
  <ul class="dropdown-menu dropdown-menu-right hotel-chrome-menu">
    <li class="dropdown-header">{{ __('Language') }}</li>
    @foreach($locales as $code => $label)
      <li>
        <form method="POST" action="{{ route('locale.update', $code) }}">
          @csrf
          <button type="submit" class="dropdown-item hotel-chrome-item {{ $currentLocale === $code ? 'is-active' : '' }}">
            <span class="hotel-chrome-code">{{ strtoupper($code) }}</span>
            <span>{{ __($label) }}</span>
          </button>
        </form>
      </li>
    @endforeach
  </ul>
</li>

<li class="dropdown hotel-chrome-dropdown">
  <a class="app-nav__item hotel-chrome-toggle" href="#" data-toggle="dropdown" aria-label="{{ __('Theme') }}">
    <i class="fa fa-moon-o hotel-theme-icon-dark" aria-hidden="true"></i>
    <i class="fa fa-sun-o hotel-theme-icon-light" aria-hidden="true"></i>
  </a>
  <ul class="dropdown-menu dropdown-menu-right hotel-chrome-menu">
    <li class="dropdown-header">{{ __('Theme') }}</li>
    <li>
      <button type="button" class="dropdown-item hotel-chrome-item" data-theme-value="light">
        <i class="fa fa-sun-o" aria-hidden="true"></i> {{ __('Light') }}
      </button>
    </li>
    <li>
      <button type="button" class="dropdown-item hotel-chrome-item" data-theme-value="dark">
        <i class="fa fa-moon-o" aria-hidden="true"></i> {{ __('Dark') }}
      </button>
    </li>
    <li>
      <button type="button" class="dropdown-item hotel-chrome-item" data-theme-value="auto">
        <i class="fa fa-desktop" aria-hidden="true"></i> {{ __('Auto') }}
      </button>
    </li>
  </ul>
</li>

<li class="dropdown hotel-chrome-dropdown">
  <a class="app-nav__item hotel-chrome-toggle" href="#" data-toggle="dropdown" aria-label="{{ __('Sidebar') }}">
    <i class="fa fa-columns hotel-sidebar-icon-charcoal" aria-hidden="true"></i>
    <i class="fa fa-window-maximize hotel-sidebar-icon-white" aria-hidden="true"></i>
  </a>
  <ul class="dropdown-menu dropdown-menu-right hotel-chrome-menu">
    <li class="dropdown-header">{{ __('Sidebar') }}</li>
    <li>
      <button type="button" class="dropdown-item hotel-chrome-item" data-sidebar-style-value="charcoal">
        <i class="fa fa-moon-o" aria-hidden="true"></i> {{ __('Charcoal') }}
      </button>
    </li>
    <li>
      <button type="button" class="dropdown-item hotel-chrome-item" data-sidebar-style-value="white">
        <i class="fa fa-sun-o" aria-hidden="true"></i> {{ __('White') }}
      </button>
    </li>
  </ul>
</li>
