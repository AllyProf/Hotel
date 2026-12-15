@extends('layouts.app')

@section('title', __('Regional Report'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-map-marker"></i> {{ __('Regional Report') }}</h1>
      <p>{{ __('Hotels and open billing by country') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Regional Report') }}</li>
    </ul>
  </div>

  <div class="mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.regional.export') }}"><i class="fa fa-download"></i> {{ __('Export CSV') }}</a>
  </div>

  <div class="tile">
    <div class="tile-body table-responsive">
      <table class="table table-hover table-bordered">
        <thead>
          <tr>
            <th>{{ __('Region / Country') }}</th>
            <th>{{ __('Hotels') }}</th>
            <th>{{ __('Cities') }}</th>
            <th>{{ __('Open billing') }}</th>
            <th>{{ __('Sample cities') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
            <tr>
              <td>{{ $row['region'] }}</td>
              <td>{{ $row['hotels'] }}</td>
              <td>{{ $row['cities'] }}</td>
              <td>{{ number_format($row['open_billing'], 2) }}</td>
              <td>{{ $row['sample_cities'] ? implode(', ', $row['sample_cities']) : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted">{{ __('No regional data yet.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
