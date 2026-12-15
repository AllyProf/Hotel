@extends('layouts.app')

@section('title', __('Registration Funnel'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-filter"></i> {{ __('Registration Funnel') }}</h1>
      <p>{{ __('Lead to booking conversion across the platform') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Registration Funnel') }}</li>
    </ul>
  </div>

  <div class="mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.funnel.export') }}"><i class="fa fa-download"></i> {{ __('Export CSV') }}</a>
  </div>

  <div class="row mb-3">
    @foreach($stages as $stage)
      <div class="col-6 col-md mb-3 mb-md-0">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __($stage['label']) }}</div>
          <div class="hd-stat__value">{{ $stage['count'] }}</div>
          <div class="hd-stat__sub">{{ $stage['conversion_from_prev'] }}% {{ __('from previous') }}</div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="tile">
    <h3 class="tile-title">{{ __('Hotels not yet fully activated') }}</h3>
    <div class="tile-body table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>{{ __('Hotel') }}</th>
            <th>{{ __('Plan') }}</th>
            <th>{{ __('Current stage') }}</th>
            <th>{{ __('Created') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($stuck as $row)
            <tr>
              <td>{{ $row['hotel']->name }}</td>
              <td>{{ $row['hotel']->plan?->name ?? '—' }}</td>
              <td><span class="badge badge-primary">{{ __(ucfirst($row['stage'])) }}</span></td>
              <td>{{ $row['hotel']->created_at?->format('Y-m-d') }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted">{{ __('All tracked hotels have booking activity.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
