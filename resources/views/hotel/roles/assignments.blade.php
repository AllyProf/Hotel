@extends('layouts.app')

@section('title', __('Bulk role assignment'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-users"></i> {{ __('Role assignments') }}</h1>
      <p>{{ __('Assign a role to multiple staff at once') }}</p>
    </div>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'assignments'])

  <div class="tile">
    <div class="tile-body">
      <form method="POST" action="{{ route('hotel.roles.assignments.store') }}">
        @csrf
        <div class="form-group">
          <label>{{ __('Role') }}</label>
          <select name="hotel_role_id" class="form-control" required>
            <option value="">{{ __('Choose role') }}</option>
            @foreach($roles as $role)
              <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label>{{ __('Staff') }}</label>
          <select name="staff_ids[]" class="form-control" multiple size="12" required>
            @foreach($staff as $member)
              <option value="{{ $member->id }}">{{ $member->displayName() }} — {{ $member->hotelRole?->name ?? __('No role') }}</option>
            @endforeach
          </select>
          <small class="text-muted">{{ __('Hold Ctrl/Cmd to select multiple') }}</small>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('Assign role') }}</button>
        <a href="{{ route('hotel.roles.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
      </form>
    </div>
  </div>
@endsection