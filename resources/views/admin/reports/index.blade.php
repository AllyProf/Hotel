@extends('layouts.app')

@section('title', __('Reports'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-bar-chart"></i> {{ __('Reports') }}</h1>
      <p>{{ __('Platform KPIs and plan distribution') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Reports') }}</li>
    </ul>
  </div>

  <div class="mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.export') }}"><i class="fa fa-download"></i> {{ __('Export CSV') }}</a>
    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.regional') }}"><i class="fa fa-map-marker"></i> {{ __('Regional Report') }}</a>
    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.funnel') }}"><i class="fa fa-filter"></i> {{ __('Registration Funnel') }}</a>
  </div>

  <div class="row mb-3">
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Hotels') }}</div>
        <div class="hd-stat__value">{{ $summary['hotels'] }}</div>
        <div class="hd-stat__sub">{{ __('Total accounts') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Active') }}</div>
        <div class="hd-stat__value">{{ $summary['active_hotels'] }}</div>
        <div class="hd-stat__sub">{{ __('Currently live') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('New (30d)') }}</div>
        <div class="hd-stat__value">{{ $summary['new_hotels_30d'] }}</div>
        <div class="hd-stat__sub">{{ __('Last 30 days') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Leads → converted') }}</div>
        <div class="hd-stat__value">{{ $summary['converted_leads'] }} / {{ $summary['leads'] }}</div>
        <div class="hd-stat__sub">{{ __('Pipeline conversion') }}</div>
      </div>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-6 col-md-4 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Paid billing') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['invoice_paid'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Collected') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-4 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Due') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['invoice_due'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Awaiting payment') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-4">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Overdue') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['invoice_overdue'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Past due') }}</div>
      </div>
    </div>
  </div>

  <div class="tile">
    <h3 class="tile-title">{{ __('Hotels by plan') }}</h3>
    <div class="tile-body table-responsive">
      <table class="table table-bordered table-hover">
        <thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Hotels') }}</th><th>{{ __('Est. MRR') }}</th></tr></thead>
        <tbody>
          @foreach($summary['plans'] as $row)
            <tr>
              <td>{{ $row['plan']->name }}</td>
              <td>{{ $row['hotels'] }}</td>
              <td>{{ number_format($row['mrr'], 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endsection
