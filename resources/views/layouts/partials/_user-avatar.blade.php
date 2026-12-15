@php
  $avatarUser = $avatarUser ?? auth()->user();
  $avatarUrl = $avatarUser?->avatarUrl();
  $avatarInitials = $avatarUser?->initials() ?: 'U';
  $avatarClass = trim('app-sidebar__user-avatar '.($avatarClass ?? ''));
  $avatarSizeStyle = $avatarStyle ?? '';
@endphp
@if($avatarUrl)
  <img
    class="{{ $avatarClass }}"
    src="{{ $avatarUrl }}"
    alt="{{ $avatarUser?->name ?: __('Profile picture') }}"
    @if($avatarSizeStyle !== '') style="{{ $avatarSizeStyle }}" @endif
  >
@else
  <div
    class="{{ $avatarClass }} app-sidebar__user-avatar--initials"
    aria-hidden="true"
    @if($avatarSizeStyle !== '') style="{{ $avatarSizeStyle }}" @endif
  >{{ $avatarInitials }}</div>
@endif
