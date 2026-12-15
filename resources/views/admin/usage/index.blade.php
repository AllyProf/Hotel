@extends('layouts.app')

@section('title', __('Usage Monitor'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-heartbeat"></i> {{ __('Usage Monitor') }}</h1>
      <p>{{ __('Plan limits vs actual usage per hotel') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Usage Monitor') }}</li>
    </ul>
  </div>

  <div class="row mb-3">
    <div class="col-6 col-md-4 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Hotels') }}</div>
        <div class="hd-stat__value">{{ count($rows) }}</div>
        <div class="hd-stat__sub">{{ __('Monitored accounts') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-4">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Near limit (≥80%)') }}</div>
        <div class="hd-stat__value">{{ $nearLimit }}</div>
        <div class="hd-stat__sub">{{ __('Rooms or users') }}</div>
      </div>
    </div>
  </div>

  <div class="tile">
    <div class="tile-body table-responsive">
      <table class="table table-hover table-bordered">
        <thead>
          <tr>
            <th>{{ __('Hotel') }}</th>
            <th>{{ __('Plan') }}</th>
            <th>{{ __('Rooms') }}</th>
            <th>{{ __('Users') }}</th>
            <th>{{ __('Branches') }}</th>
            <th>{{ __('CM bookings') }}</th>
            <th>{{ __('Updated') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
            <tr class="{{ (($row['rooms_pct'] ?? 0) >= 80 || ($row['users_pct'] ?? 0) >= 80) ? 'table-warning' : '' }}">
              <td>{{ $row['hotel']->name }}</td>
              <td>{{ $row['hotel']->plan?->name ?? '—' }}</td>
              <td>
                {{ $row['rooms'] }}@if($row['max_rooms']) / {{ $row['max_rooms'] }}@endif
                @if($row['rooms_pct'] !== null)<small class="text-muted">({{ $row['rooms_pct'] }}%)</small>@endif
              </td>
              <td>
                {{ $row['users'] }}@if($row['max_users']) / {{ $row['max_users'] }}@endif
                @if($row['users_pct'] !== null)<small class="text-muted">({{ $row['users_pct'] }}%)</small>@endif
              </td>
              <td>{{ $row['branches'] }}</td>
              <td>{{ $row['reservations'] }}</td>
              <td>{{ $row['last_activity']?->format('Y-m-d') }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted">{{ __('No hotels yet.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
