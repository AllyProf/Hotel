@php
  $actor = auth()->user();
  $canStaff = $actor->isHotelAdmin() || $actor->hasAnyPermission(['staff.view', 'staff.manage']);
  $canManageStaff = $actor->isHotelAdmin() || $actor->hasPermission('staff.manage');
  $canRoles = $actor->isHotelAdmin() || $actor->hasPermission('roles.manage');
  $canAccess = $actor->isHotelAdmin() || $actor->hasAnyPermission(['staff.manage', 'roles.manage', 'audit.view', 'access.security.manage']);
  $canAudit = $actor->isHotelAdmin() || $actor->hasAnyPermission(['audit.view', 'settings.view', 'settings.manage']);
  $active = $active ?? '';
@endphp
@if($canStaff || $canRoles || $canAccess || $canAudit)
  <div class="mb-3 d-flex flex-wrap" style="gap:8px;">
    @if($canStaff)
      <a class="btn btn-sm {{ $active === 'staff' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.staff.index') }}">{{ __('Staff') }}</a>
    @endif
    @if($canManageStaff)
      <a class="btn btn-sm {{ $active === 'invitations' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.invitations.index') }}">{{ __('Invitations') }}</a>
    @endif
    @if($canRoles)
      <a class="btn btn-sm {{ $active === 'roles' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.roles.index') }}">{{ __('Roles') }}</a>
      <a class="btn btn-sm {{ $active === 'matrix' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.roles.matrix') }}">{{ __('Permissions matrix') }}</a>
      <a class="btn btn-sm {{ $active === 'assignments' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.roles.assignments') }}">{{ __('Assignments') }}</a>
    @endif
    @if($canAccess)
      <a class="btn btn-sm {{ $active === 'access' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.access-security.index') }}">{{ __('Access & Security') }}</a>
    @endif
    @if($canAudit)
      <a class="btn btn-sm {{ $active === 'audit' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('hotel.audit-logs.index') }}">{{ __('Audit Logs') }}</a>
    @endif
  </div>
@endif
