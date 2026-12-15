@extends('layouts.app')

@section('title', __('Invitation settings'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-cog"></i> {{ __('Invitation settings') }}</h1>
    </div>
  </div>

  <div class="tile">
  <div class="tile-body">
    <form method="POST" action="{{ route('hotel.invitations.settings.update') }}">
      @csrf
      <div class="form-group">
        <label>{{ __('Invitation TTL (minutes)') }}</label>
        <input type="number" name="invitation_ttl_minutes" class="form-control" value="{{ old('invitation_ttl_minutes', $access['invitation_ttl_minutes'] ?? 60) }}" min="5" max="10080">
      </div>
      <div class="form-group">
        <label>{{ __('Max resends') }}</label>
        <input type="number" name="invitation_max_resends" class="form-control" value="{{ old('invitation_max_resends', $access['invitation_max_resends'] ?? 5) }}" min="0" max="50">
      </div>
      <button class="btn btn-primary" type="submit">{{ __('Save') }}</button>
      <a class="btn btn-secondary" href="{{ route('hotel.invitations.index') }}">{{ __('Back') }}</a>
    </form>
  </div>
  </div>
@endsection