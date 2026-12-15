@php
  $sidebarUser = auth()->user();
  $sidebarUserName = trim((string) ($sidebarUser?->name ?? ''));
  if ($sidebarUserName === '') {
    $sidebarUserName = (string) ($sidebarUser?->email ?? 'User');
  }
  $sidebarRoleLabel = $sidebarUser?->sidebarDesignation() ?: __('Platform Owner');

  $platformBrand = trim((string) config('app.name', 'Hotel SaaS'));
  if ($platformBrand === '' || strcasecmp($platformBrand, 'Laravel') === 0) {
    $platformBrand = 'Hotel SaaS';
  }
  $platformInitial = mb_strtoupper(mb_substr($platformBrand, 0, 1));
  $platformLogo = null;
  $platformSidebarLogoScale = 1.5;

  $hotelsActive = request()->routeIs('admin.hotels.*') || request()->routeIs('admin.plans.*');
  $commerceActive = request()->routeIs('admin.payments.*') || request()->routeIs('admin.usage.*');
  $supportActive = request()->routeIs('admin.support-tickets.*');
  $insightsActive = request()->routeIs('admin.reports.*');
  $pipelineActive = request()->routeIs('admin.demo-leads.*');
  $systemActive = request()->routeIs('admin.integrations.*')
    || request()->routeIs('admin.activity-logs.*')
    || request()->routeIs('admin.settings.*');

  try {
    $platformSettings = app(\App\Services\PlatformSettingsService::class);
    $platformBrand = $platformSettings->appName();
    $platformInitial = mb_strtoupper(mb_substr($platformBrand, 0, 1));
    $platformLogo = $platformSettings->logoUrl();
    $platformSidebarLogoScale = min(3, max(1, (float) ($platformSettings->branding()['sidebar_logo_scale'] ?? 1.5)));
  } catch (\Throwable) {
    // keep config fallback
  }
@endphp

<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar hotel-sidebar">
  <div class="hotel-sidebar__property">
    <div class="hotel-sidebar__property-logo {{ $platformLogo ? 'has-image' : '' }}" style="--sidebar-logo-scale: {{ number_format($platformSidebarLogoScale, 1, '.', '') }};">
      @if($platformLogo)
        <img src="{{ $platformLogo }}" alt="{{ $platformBrand }}" class="hotel-sidebar__property-logo-img">
      @else
        <span role="img" aria-label="{{ $platformBrand }}">{{ $platformInitial }}</span>
      @endif
    </div>
  </div>

  <div class="app-sidebar__user hotel-sidebar__user">
    @include('layouts.partials._user-avatar', ['avatarUser' => $sidebarUser])
    <div class="app-sidebar__user-info">
      <p class="app-sidebar__user-name">{{ $sidebarUserName }}</p>
      <p class="app-sidebar__user-designation">{{ $sidebarRoleLabel }}</p>
    </div>
  </div>

  <ul class="app-menu hotel-sidebar__menu">
    <li>
      <a class="app-menu__item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <i class="app-menu__icon fa fa-dashboard"></i>
        <span class="app-menu__label">{{ __('Dashboard') }}</span>
      </a>
    </li>

    <li class="treeview {{ $hotelsActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $hotelsActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-building"></i>
        <span class="app-menu__label">{{ __('Hotels') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.hotels.index') ? 'active' : '' }}" href="{{ route('admin.hotels.index') }}"><i class="icon fa fa-list"></i> {{ __('All Hotels') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.hotels.create') ? 'active' : '' }}" href="{{ route('admin.hotels.create') }}"><i class="icon fa fa-plus"></i> {{ __('Create Hotel') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" href="{{ route('admin.plans.index') }}"><i class="icon fa fa-credit-card"></i> {{ __('Subscriptions') }}</a></li>
      </ul>
    </li>

    <li class="treeview {{ $commerceActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $commerceActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-money"></i>
        <span class="app-menu__label">{{ __('Billing') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}"><i class="icon fa fa-file-text-o"></i> {{ __('Payments') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.usage.*') ? 'active' : '' }}" href="{{ route('admin.usage.index') }}"><i class="icon fa fa-heartbeat"></i> {{ __('Usage Monitor') }}</a></li>
      </ul>
    </li>

    <li class="treeview {{ $supportActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $supportActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-ticket"></i>
        <span class="app-menu__label">{{ __('Support') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.support-tickets.index') || request()->routeIs('admin.support-tickets.show') ? 'active' : '' }}" href="{{ route('admin.support-tickets.index') }}"><i class="icon fa fa-list"></i> {{ __('All tickets') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.support-tickets.create') ? 'active' : '' }}" href="{{ route('admin.support-tickets.create') }}"><i class="icon fa fa-plus"></i> {{ __('New ticket') }}</a></li>
      </ul>
    </li>

    <li class="treeview {{ $insightsActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $insightsActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-bar-chart"></i>
        <span class="app-menu__label">{{ __('Insights') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.reports.index') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}"><i class="icon fa fa-bar-chart"></i> {{ __('Reports') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.reports.regional') ? 'active' : '' }}" href="{{ route('admin.reports.regional') }}"><i class="icon fa fa-map-marker"></i> {{ __('Regional Report') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.reports.funnel') ? 'active' : '' }}" href="{{ route('admin.reports.funnel') }}"><i class="icon fa fa-filter"></i> {{ __('Registration Funnel') }}</a></li>
      </ul>
    </li>

    <li class="treeview {{ $pipelineActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $pipelineActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-envelope"></i>
        <span class="app-menu__label">{{ __('Pipeline') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.demo-leads.index') || request()->routeIs('admin.demo-leads.edit') ? 'active' : '' }}" href="{{ route('admin.demo-leads.index') }}"><i class="icon fa fa-list"></i> {{ __('Demo Leads') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.demo-leads.create') ? 'active' : '' }}" href="{{ route('admin.demo-leads.create') }}"><i class="icon fa fa-plus"></i> {{ __('Add demo lead') }}</a></li>
      </ul>
    </li>

    <li class="treeview {{ $systemActive ? 'is-expanded' : '' }}">
      <a class="app-menu__item {{ $systemActive ? 'active' : '' }}" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-cogs"></i>
        <span class="app-menu__label">{{ __('System') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="icon fa fa-cog"></i> {{ __('Settings') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.integrations.*') || (request()->routeIs('admin.settings.*') && request('tab') === 'integrations') ? 'active' : '' }}" href="{{ route('admin.settings.index', ['tab' => 'integrations']) }}"><i class="icon fa fa-plug"></i> {{ __('Integrations') }}</a></li>
        <li><a class="treeview-item {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" href="{{ route('admin.activity-logs.index') }}"><i class="icon fa fa-history"></i> {{ __('Activity Logs') }}</a></li>
      </ul>
    </li>
  </ul>
</aside>
