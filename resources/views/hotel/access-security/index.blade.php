@extends('layouts.app')

@section('title', __('Access & Security'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-lock"></i> {{ __('Access & Security') }}</h1>
      <p>{{ __('Lockouts, sessions, IP rules, and sign-in hours') }}</p>
    </div>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'access'])

  <div class="row">
    <div class="col-lg-6">
      <div class="tile">
        <h3 class="tile-title">{{ __('Settings') }}</h3>
        <div class="tile-body">
          @if(auth()->user()->isHotelAdmin() || auth()->user()->hasAnyPermission(['access.security.manage', 'staff.manage']))
            <form method="POST" action="{{ route('hotel.access-security.settings.update') }}">
              @csrf
              <div class="row">
                <div class="col-md-6 form-group">
                  <label>{{ __('Max failed attempts') }}</label>
                  <input class="form-control" type="number" name="lockout_max_attempts" value="{{ old('lockout_max_attempts', $access['lockout_max_attempts'] ?? 5) }}" min="1">
                </div>
                <div class="col-md-6 form-group">
                  <label>{{ __('Lockout minutes') }}</label>
                  <input class="form-control" type="number" name="lockout_minutes" value="{{ old('lockout_minutes', $access['lockout_minutes'] ?? 15) }}" min="1">
                </div>
              </div>
              <div class="form-group">
                <label>{{ __('Allowed IPs (one per line, empty = all)') }}</label>
                <textarea class="form-control" name="allowed_ips" rows="3">@foreach($access['allowed_ips'] ?? [] as $ip){{ $ip }}
@endforeach</textarea>
              </div>
              <div class="row">
                <div class="col-md-4 form-group">
                  <label>{{ __('Access start') }}</label>
                  <input class="form-control" type="time" name="access_start" value="{{ old('access_start', $access['access_start'] ?? '00:00') }}">
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ __('Access end') }}</label>
                  <input class="form-control" type="time" name="access_end" value="{{ old('access_end', $access['access_end'] ?? '23:59') }}">
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ __('Timezone') }}</label>
                  <input class="form-control" name="timezone" value="{{ old('timezone', $access['timezone'] ?? '') }}" placeholder="{{ config('app.timezone') }}">
                </div>
              </div>
              <div class="form-group">
                <label>{{ __('Access days') }}</label>
                @php $days = $access['access_days'] ?? ['mon','tue','wed','thu','fri','sat','sun']; @endphp
                @foreach(['mon','tue','wed','thu','fri','sat','sun'] as $day)
                  <label class="mr-3"><input type="checkbox" name="access_days[]" value="{{ $day }}" @checked(in_array($day, $days, true))> {{ strtoupper($day) }}</label>
                @endforeach
              </div>
              <div class="form-check mb-3">
                <label class="form-check-label">
                  <input type="checkbox" name="two_factor_staff" value="1" @checked(old('two_factor_staff', !empty($access['two_factor_staff'])))> {{ __('Require 2FA for all hotel staff') }}
                </label>
              </div>
              <div class="form-group">
                <label>{{ __('Audit retention (days, optional)') }}</label>
                <input class="form-control" type="number" name="audit_retention_days" value="{{ old('audit_retention_days', $access['audit_retention_days'] ?? '') }}" min="1">
              </div>
              <button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button>
              <a class="btn btn-link" href="{{ route('hotel.invitations.settings') }}">{{ __('Invitation settings') }}</a>
            </form>
          @else
            <p class="text-muted mb-0">{{ __('You can review lockouts and sessions. Ask an administrator to change access settings.') }}</p>
          @endif
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="tile">
        <h3 class="tile-title">{{ __('Locked staff') }}</h3>
        <div class="tile-body">
          <ul class="list-group">
            @forelse($lockedStaff as $member)
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                  <a href="{{ route('hotel.staff.show', $member) }}">{{ $member->displayName() }}</a>
                  <small class="text-muted d-block">{{ $member->email }}</small>
                </div>
                <form method="POST" action="{{ route('hotel.access-security.unlock', $member) }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Unlock') }}</button></form>
              </li>
            @empty
              <li class="list-group-item text-muted">{{ __('No locked accounts') }}</li>
            @endforelse
          </ul>
        </div>
      </div>
    </div>
  </div>

  <div class="tile">
    <h3 class="tile-title">{{ __('Active staff sessions') }}</h3>
    <div class="tile-body table-responsive">
      <table class="table table-sm table-bordered">
        <thead><tr><th>{{ __('User') }}</th><th>{{ __('Last activity') }}</th><th>{{ __('IP') }}</th><th></th></tr></thead>
        <tbody>
          @forelse($activeSessions as $session)
            @php $u = $usersById[$session->user_id] ?? null; @endphp
            <tr>
              <td>
                @if($u)
                  <a href="{{ route('hotel.staff.show', $u) }}">{{ $u->displayName() }}</a>
                  <small class="text-muted d-block">{{ $u->email }}</small>
                @else
                  #{{ $session->user_id }}
                @endif
              </td>
              <td>{{ $session->last_activity ? \Carbon\Carbon::createFromTimestamp($session->last_activity)->format('Y-m-d H:i') : '—' }}</td>
              <td>{{ $session->ip_address ?? '—' }}</td>
              <td class="text-nowrap">
                <form method="POST" action="{{ route('hotel.access-security.sessions.revoke', $session->id) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">{{ __('Revoke') }}</button></form>
                @if($u)
                  <form method="POST" action="{{ route('hotel.access-security.sessions.revoke-all', $u) }}" class="d-inline">@csrf<button class="btn btn-xs btn-outline-danger">{{ __('Revoke all') }}</button></form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted text-center">{{ __('No active sessions') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="tile">
    <h3 class="tile-title">{{ __('Recent failed sign-ins') }}</h3>
    <div class="tile-body table-responsive">
      <table class="table table-sm table-bordered">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Email') }}</th><th>{{ __('IP') }}</th><th>{{ __('Reason') }}</th></tr></thead>
        <tbody>
          @forelse($failedAttempts as $attempt)
            <tr>
              <td>{{ $attempt->created_at?->format('Y-m-d H:i') }}</td>
              <td>{{ $attempt->email }}</td>
              <td>{{ $attempt->ip_address }}</td>
              <td>{{ $attempt->failure_reason }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted text-center">{{ __('No failed attempts recorded') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection