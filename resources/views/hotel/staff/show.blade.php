@extends('layouts.app')

@section('title', __('Staff profile'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-user"></i> {{ __('Staff profile') }}</h1>
      <p>{{ $staff->displayName() }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.staff.index') }}">{{ __('Staff') }}</a></li>
      <li class="breadcrumb-item">{{ __('Profile') }}</li>
    </ul>
  </div>

  <div class="tile">
    <div class="tile-body">
      <div class="d-flex align-items-center mb-4">
        @if($staff->avatarUrl())
          <img src="{{ $staff->avatarUrl() }}" alt="{{ $staff->displayName() }}" style="width:72px;height:72px;border-radius:50%;object-fit:cover;" class="mr-3">
        @endif
        <div>
          <h3 class="mb-1">{{ $staff->displayName() }}</h3>
          <div class="text-muted">{{ $staff->job_title ?: __('Staff member') }}</div>
        </div>
      </div>

      <dl class="row">
        <dt class="col-sm-3">{{ __('Employee ID') }}</dt><dd class="col-sm-9">{{ $staff->employee_id ?: '—' }}</dd>
        <dt class="col-sm-3">{{ __('Email') }}</dt><dd class="col-sm-9">{{ $staff->email }}</dd>
        <dt class="col-sm-3">{{ __('Phone') }}</dt><dd class="col-sm-9">{{ trim(($staff->phone_country_code ?? '').' '.($staff->phone ?? '')) ?: '—' }}</dd>
        <dt class="col-sm-3">{{ __('Gender') }}</dt><dd class="col-sm-9">{{ $staff->gender ? __(ucwords(str_replace('_', ' ', $staff->gender))) : '—' }}</dd>
        <dt class="col-sm-3">{{ __('Department') }}</dt><dd class="col-sm-9">{{ $staff->department?->name ?? '—' }}</dd>
        <dt class="col-sm-3">{{ __('Role') }}</dt><dd class="col-sm-9">{{ $staff->hotelRole?->name ?? '—' }}</dd>
        <dt class="col-sm-3">{{ __('Branch') }}</dt><dd class="col-sm-9">{{ $staff->branch?->name ?? '—' }}</dd>
        <dt class="col-sm-3">{{ __('Account status') }}</dt><dd class="col-sm-9">{{ __(ucwords(str_replace('_', ' ', $staff->account_status))) }}</dd>
        <dt class="col-sm-3">{{ __('Last login') }}</dt><dd class="col-sm-9">{{ $staff->last_login_at?->format('Y-m-d H:i') ?? '—' }}</dd>
        <dt class="col-sm-3">{{ __('Invited') }}</dt>
        <dd class="col-sm-9">
          {{ $staff->invited_at?->format('Y-m-d H:i') ?? '—' }}
          @if($staff->invitation_delivery_status)
            <span class="badge badge-secondary">{{ $staff->invitation_delivery_status }}</span>
          @endif
          @if(auth()->user()->hasPermission('staff.manage') && $staff->account_status === \App\Models\User::STATUS_PENDING_ACTIVATION)
            <a href="{{ route('hotel.invitations.index', ['status' => 'pending']) }}">{{ __('Open invitations') }}</a>
          @endif
        </dd>
        <dt class="col-sm-3">{{ __('Last login IP') }}</dt><dd class="col-sm-9">{{ $staff->last_login_ip ?: '—' }}</dd>
      </dl>

      @if($staff->staffDocuments->isNotEmpty())
        <h5>{{ __('Documents') }}</h5>
        <ul class="mb-0">
          @foreach($staff->staffDocuments as $document)
            <li>{{ $document->label ?: $document->document_key }} — {{ $document->original_name }}</li>
          @endforeach
        </ul>
      @endif

      @if($canManageSecurityPersonnel ?? false)
        <hr>
        <h5><i class="fa fa-shield"></i> {{ __('Physical Security') }}</h5>
        @if($staff->securityPersonnel)
          <p class="mb-2">
            {{ __('Enrolled as') }}
            <strong>{{ $securityRoles[$staff->securityPersonnel->security_role] ?? $staff->securityPersonnel->security_role }}</strong>
            · {{ __(ucfirst($staff->securityPersonnel->status)) }}
            —
            <a href="{{ route('hotel.security.personnel.index') }}">{{ __('Open personnel') }}</a>
          </p>
        @else
          <p class="text-muted small">{{ __('Not enrolled in security operations yet.') }}</p>
        @endif
        <form method="POST" action="{{ route('hotel.security.personnel.enroll-staff', $staff) }}" class="form-inline flex-wrap">
          @csrf
          <select name="security_role" class="form-control form-control-sm mr-2 mb-2" required>
            @foreach($securityRoles as $key => $label)
              <option value="{{ $key }}" @selected(($staff->securityPersonnel?->security_role ?? 'guard') === $key)>{{ $label }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-sm btn-outline-primary mb-2">
            {{ $staff->securityPersonnel ? __('Update security role') : __('Enroll in security') }}
          </button>
        </form>
      @elseif($staff->securityPersonnel)
        <hr>
        <p class="mb-0">
          <i class="fa fa-shield"></i>
          {{ __('Security role') }}:
          <strong>{{ $securityRoles[$staff->securityPersonnel->security_role] ?? $staff->securityPersonnel->security_role }}</strong>
        </p>
      @endif
    </div>
    <div class="tile-footer d-flex flex-wrap align-items-center" style="gap:8px;">
      @if(auth()->user()->hasPermission('staff.manage'))
        <a class="btn btn-primary" href="{{ route('hotel.staff.edit', $staff) }}">{{ __('Edit staff') }}</a>
        @if($staff->account_status === \App\Models\User::STATUS_ARCHIVED)
          <form method="POST" action="{{ route('hotel.staff.restore', $staff) }}">@csrf<button class="btn btn-secondary" type="submit">{{ __('Restore') }}</button></form>
        @elseif(! auth()->user()->is($staff))
          <form method="POST" action="{{ route('hotel.staff.archive', $staff) }}">@csrf<button class="btn btn-warning" type="submit">{{ __('Archive') }}</button></form>
        @endif
        @if($staff->account_status === \App\Models\User::STATUS_LOCKED)
          <form method="POST" action="{{ route('hotel.staff.unlock', $staff) }}">@csrf<button class="btn btn-outline-primary" type="submit">{{ __('Unlock') }}</button></form>
        @endif
      @endif
      @if(auth()->user()->hasPermission('staff.gdpr') || auth()->user()->isHotelAdmin())
        <a class="btn btn-outline-secondary" href="{{ route('hotel.staff.gdpr-export', $staff) }}">{{ __('Export data') }}</a>
        @if(! auth()->user()->is($staff))
          <form method="POST" action="{{ route('hotel.staff.gdpr-erase', $staff) }}" class="js-swal-delete"
            data-title="{{ __('Erase personal data?') }}"
            data-text="{{ __('This anonymizes the account and archives it. This cannot be undone.') }}">
            @csrf
            <button class="btn btn-outline-danger" type="submit">{{ __('Erase data') }}</button>
          </form>
        @endif
      @endif
      <a class="btn btn-secondary" href="{{ route('hotel.staff.index') }}">{{ __('Back to directory') }}</a>
    </div>
  </div>
@endsection
