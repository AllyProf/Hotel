@php
  $headerBrand = trim((string) ($headerBrand ?? ''));
  if ($headerBrand === '' || strcasecmp($headerBrand, 'Laravel') === 0) {
    $headerBrand = 'Hotel SaaS';
  }
@endphp
<header class="app-header {{ !empty($showBranchSwitcher) && $activeBranch ? 'has-branch-switcher' : '' }}">
  <a class="app-header__logo" href="{{ route('dashboard') }}" aria-label="{{ $headerBrand }}" title="{{ $headerBrand }}">
    <span class="app-header__logo-text">{{ $headerBrand }}</span>
  </a>
  <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="{{ __('Hide Sidebar') }}"></a>

  <div class="app-header__bar">
    <div class="app-header__left">
      @if(!empty($showBranchSwitcher) && $activeBranch)
        <div class="dropdown branch-switcher">
          <a class="app-nav__item branch-switcher__toggle" href="#" data-toggle="dropdown" aria-label="{{ __('Switch branch') }}">
            <i class="fa fa-sitemap" aria-hidden="true"></i>
            <span class="branch-switcher__label">{{ $activeBranch->name }}</span>
            <i class="fa fa-caret-down branch-switcher__caret" aria-hidden="true"></i>
          </a>
          <ul class="dropdown-menu branch-switcher__menu">
            <li class="dropdown-header">{{ __('Switch branch') }}</li>
            @foreach($switcherBranches as $branch)
              <li>
                @if($branch->id === $activeBranch->id)
                  <span class="dropdown-item branch-switcher__item is-active">
                    <i class="fa fa-check branch-switcher__check"></i>
                    <span>
                      {{ $branch->name }}
                      @if($branch->is_headquarters)
                        <small class="d-block text-muted">{{ __('Headquarters') }}</small>
                      @endif
                    </span>
                  </span>
                @else
                  <form action="{{ route('hotel.branches.switch') }}" method="POST">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                    <button type="submit" class="dropdown-item branch-switcher__item">
                      <span>
                        {{ $branch->name }}
                        @if($branch->is_headquarters)
                          <small class="d-block text-muted">{{ __('Headquarters') }}</small>
                        @endif
                      </span>
                    </button>
                  </form>
                @endif
              </li>
            @endforeach
            <li class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item branch-switcher__manage" href="{{ route('hotel.branches.index') }}">
                <i class="fa fa-cog"></i> {{ __('Manage branches') }}
              </a>
            </li>
          </ul>
        </div>
      @endif
    </div>

    <div class="app-header__right">
      @php
        $headerClockTz = trim((string) (auth()->user()?->hotel?->timezone ?: config('app.timezone', 'UTC')));
        if ($headerClockTz === '') {
          $headerClockTz = 'UTC';
        }
        try {
          $headerNow = now($headerClockTz);
        } catch (\Throwable) {
          $headerClockTz = (string) config('app.timezone', 'UTC');
          $headerNow = now($headerClockTz);
        }
      @endphp
      <div
        class="app-header-clock"
        data-header-clock
        data-timezone="{{ $headerClockTz }}"
        title="{{ $headerClockTz }}"
      >
        <span class="app-header-clock__date" data-header-clock-date>{{ $headerNow->format('D, d M Y') }}</span>
        <span class="app-header-clock__time" data-header-clock-time>{{ $headerNow->format('H:i:s') }}</span>
      </div>

      <form
        class="app-header-search"
        role="search"
        data-global-search
        data-suggest-url="{{ url('/search/suggest') }}"
        autocomplete="off"
      >
        <label class="sr-only" for="global-header-search">{{ __('Search') }}</label>
        <i class="fa fa-search app-header-search__icon" aria-hidden="true"></i>
        <input
          id="global-header-search"
          class="app-header-search__input"
          type="search"
          name="q"
          data-global-search-input
          placeholder="{{ __('Search modules…') }}"
          autocomplete="off"
        >
        <button type="button" class="app-header-search__btn" data-global-search-go aria-label="{{ __('Open') }}">
          <i class="fa fa-arrow-right" aria-hidden="true"></i>
        </button>
        <div class="app-header-search__panel" data-global-search-panel hidden></div>
      </form>

      <ul class="app-nav app-nav--tools">
        @include('layouts.partials._header-locale-theme')
        <li class="dropdown hotel-chrome-dropdown">
          <a class="app-nav__item hotel-chrome-toggle hotel-chrome-toggle--profile" href="#" data-toggle="dropdown" aria-label="{{ __('Open Profile Menu') }}">
            <i class="fa fa-user" aria-hidden="true"></i>
            <span class="hotel-chrome-toggle__text d-none d-lg-inline">{{ __('Account') }}</span>
            <i class="fa fa-caret-down hotel-chrome-caret d-none d-lg-inline" aria-hidden="true"></i>
          </a>
          <ul class="dropdown-menu settings-menu dropdown-menu-right hotel-chrome-menu">
            <li class="dropdown-header">{{ auth()->user()?->name }}</li>
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="fa fa-user fa-fw"></i> {{ __('Profile') }}</a></li>
            @if(auth()->user()?->isPlatformOwner())
              <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="fa fa-cog fa-fw"></i> {{ __('Settings') }}</a></li>
            @elseif(auth()->user()?->isHotelAdmin() || auth()->user()?->hasPermission('settings.view') || auth()->user()?->hasPermission('settings.manage'))
              <li><a class="dropdown-item" href="{{ route('hotel.settings.index') }}"><i class="fa fa-cog fa-fw"></i> {{ __('Settings') }}</a></li>
            @endif
            <li>
              <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item border-0 bg-transparent w-100 text-left">
                  <i class="fa fa-sign-out fa-fw"></i> {{ __('Logout') }}
                </button>
              </form>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</header>
