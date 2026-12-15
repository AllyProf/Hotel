@php
  $sidebarUser = auth()->user();
  $sidebarUserName = trim((string) ($sidebarUser?->name ?? ''));
  if ($sidebarUserName === '') {
    $sidebarUserName = (string) ($sidebarUser?->email ?? 'User');
  }
  $sidebarInitials = collect(preg_split('/\s+/', $sidebarUserName))
    ->filter()
    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
    ->take(2)
    ->implode('');
  $sidebarRoleLabel = $sidebarUser?->hotelRole?->name ?: $sidebarUser?->sidebarDesignation();
  $sidebarHotelName = trim((string) ($hotel?->display_name ?: $hotel?->name ?: 'Hotel'));
  $sidebarHotelInitial = mb_strtoupper(mb_substr($sidebarHotelName, 0, 1));
  $sidebarHotelLogo = $hotel?->logoUrl();
  $sidebarLogoScale = min(3, max(1, (float) ($hotel?->sidebar_logo_scale ?? 1.5)));
@endphp

<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar hotel-sidebar">
  <div class="hotel-sidebar__property">
    <div class="hotel-sidebar__property-logo {{ $sidebarHotelLogo ? 'has-image' : '' }}" style="--sidebar-logo-scale: {{ number_format($sidebarLogoScale, 1, '.', '') }};">
      @if($sidebarHotelLogo)
        <img src="{{ $sidebarHotelLogo }}" alt="{{ $sidebarHotelName }}" class="hotel-sidebar__property-logo-img">
      @else
        <span role="img" aria-label="{{ $sidebarHotelName }}">{{ $sidebarHotelInitial }}</span>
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
    @forelse($sidebarGroups as $group)
      @if(($group['type'] ?? 'tree') === 'link')
        <li>
          <a class="app-menu__item {{ !empty($group['active']) ? 'active' : '' }}" href="{{ $group['url'] }}">
            <i class="app-menu__icon {{ $group['icon'] }}"></i>
            <span class="app-menu__label">{{ $group['label'] }}</span>
          </a>
        </li>
      @else
        <li class="treeview {{ !empty($group['expanded']) ? 'is-expanded' : '' }}">
          <a class="app-menu__item {{ !empty($group['active']) ? 'active' : '' }}" href="#" data-toggle="treeview">
            <i class="app-menu__icon {{ $group['icon'] }}"></i>
            <span class="app-menu__label">{{ $group['label'] }}</span>
            <i class="treeview-indicator fa fa-angle-right"></i>
          </a>
          <ul class="treeview-menu">
            @foreach($group['items'] as $item)
              <li>
                <a class="treeview-item {{ !empty($item['active']) ? 'active' : '' }}" href="{{ $item['url'] }}">
                  <i class="icon {{ $item['icon'] }}"></i> {{ $item['label'] }}
                </a>
              </li>
            @endforeach
          </ul>
        </li>
      @endif
    @empty
      <li>
        <span class="app-menu__item hotel-sidebar__empty">
          <i class="app-menu__icon fa fa-lock"></i>
          <span class="app-menu__label">{{ __('No modules assigned to your role') }}</span>
        </span>
      </li>
    @endforelse
  </ul>
</aside>
