@extends('layouts.app')

@section('title', __('Dashboard'))

@push('styles')
  <style>
    :root {
      --hd-brand: var(--brand, #940000);
      --hd-brand-dark: var(--brand-dark, #7a0000);
      --hd-card-bg: #fff;
      --hd-card-border: #e5e7eb;
      --hd-card-line: #eee;
      --hd-text: #111827;
      --hd-text-soft: #333;
      --hd-muted: #6b7280;
      --hd-muted-2: #9ca3af;
    }

    html[data-hotel-theme="dark"] {
      --hd-card-bg: #1b1f24;
      --hd-card-border: rgba(255, 255, 255, 0.12);
      --hd-card-line: rgba(255, 255, 255, 0.1);
      --hd-text: #eef1f4;
      --hd-text-soft: #e8eaed;
      --hd-muted: #a7b0ba;
      --hd-muted-2: #8b949e;
    }

    .hd-stat {
      background: var(--hd-card-bg);
      border: 1px solid var(--hd-card-border);
      border-radius: 4px;
      padding: 18px 20px;
      height: 100%;
      transition: border-color 0.15s, box-shadow 0.15s;
    }

    a.text-decoration-none:hover .hd-stat {
      border-color: var(--hd-brand);
      box-shadow: 0 1px 4px rgba(26, 18, 16, 0.06);
    }

    .hd-stat__label {
      font-size: 12px;
      font-weight: 700;
      color: var(--hd-muted);
      text-transform: uppercase;
      letter-spacing: 0.03em;
      margin-bottom: 6px;
    }

    .hd-stat__value {
      font-size: 28px;
      font-weight: 700;
      color: var(--hd-text);
      line-height: 1.1;
    }

    .hd-stat__sub {
      font-size: 12px;
      color: var(--hd-muted-2);
      margin-top: 4px;
    }

    .hd-stat.is-brand {
      border-top: 3px solid var(--hd-brand);
    }

    .hd-panel {
      background: var(--hd-card-bg);
      border: 1px solid var(--hd-card-border);
      border-radius: 4px;
      height: 100%;
    }

    .hd-panel__head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 14px 18px;
      border-bottom: 1px solid var(--hd-card-line);
    }

    .hd-panel__head h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--hd-text-soft);
    }

    .hd-panel__body {
      padding: 16px 18px;
    }

    .hd-panel__body p {
      color: var(--hd-muted);
      font-size: 13px;
      margin-bottom: 14px;
    }

    .hd-quick {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .hd-quick a {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 14px;
      border: 1px solid var(--hd-card-border);
      border-radius: 4px;
      background: var(--hd-card-bg);
      color: var(--hd-text-soft);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      transition: border-color 0.15s, color 0.15s, background 0.15s;
    }

    .hd-quick a:hover {
      border-color: var(--hd-brand);
      color: var(--hd-brand);
      background: rgba(148, 0, 0, 0.08);
      text-decoration: none;
    }

    .hd-quick a.is-primary {
      background: var(--hd-brand);
      border-color: var(--hd-brand);
      color: #fff;
    }

    .hd-quick a.is-primary:hover {
      background: var(--hd-brand-dark);
      border-color: var(--hd-brand-dark);
      color: #fff;
    }

    .hd-shortcuts {
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .hd-shortcuts li + li {
      margin-top: 10px;
    }

    .hd-shortcuts a {
      color: var(--hd-text-soft);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
    }

    .hd-shortcuts a:hover {
      color: var(--hd-brand);
    }

    .hd-shortcuts i {
      width: 18px;
      margin-right: 4px;
      color: var(--hd-brand);
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-dashboard"></i> {{ __('Dashboard') }}</h1>
      <p>{{ __('Platform overview — manage hotel accounts from here.') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="#">{{ __('Dashboard') }}</a></li>
    </ul>
  </div>

  <div class="row mb-3">
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <a href="{{ route('admin.hotels.index') }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('Total Hotels') }}</div>
          <div class="hd-stat__value">{{ $hotelsCount }}</div>
          <div class="hd-stat__sub">{{ __('All accounts') }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <a href="{{ route('admin.hotels.index') }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('Active Hotels') }}</div>
          <div class="hd-stat__value">{{ $activeHotelsCount }}</div>
          <div class="hd-stat__sub">{{ __('Currently live') }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <a href="{{ route('admin.support-tickets.index', ['status' => 'open']) }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('Open tickets') }}</div>
          <div class="hd-stat__value">{{ $openTickets }}</div>
          <div class="hd-stat__sub">{{ __('Needs attention') }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.demo-leads.index', ['status' => 'new']) }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('New leads') }}</div>
          <div class="hd-stat__value">{{ $newLeads }}</div>
          <div class="hd-stat__sub">{{ __('Ready to convert') }}</div>
        </div>
      </a>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-6 col-md-3 mb-3 mb-md-0">
      <a href="{{ route('admin.payments.index', ['status' => 'overdue']) }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('Overdue billing') }}</div>
          <div class="hd-stat__value">{{ number_format($overdueBilling, 0) }}</div>
          <div class="hd-stat__sub">{{ __('Outstanding total') }}</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.usage.index') }}" class="text-decoration-none">
        <div class="hd-stat is-brand">
          <div class="hd-stat__label">{{ __('Near plan limit') }}</div>
          <div class="hd-stat__value">{{ $usageNearLimit }}</div>
          <div class="hd-stat__sub">{{ __('≥ 80% of plan') }}</div>
        </div>
      </a>
    </div>
  </div>

  <div class="row">
    <div class="col-md-8 mb-4 mb-md-0">
      <div class="hd-panel">
        <div class="hd-panel__head">
          <h3>{{ __('Quick Actions') }}</h3>
        </div>
        <div class="hd-panel__body">
          <p>{{ __('As the platform owner, you can register new hotels on the system. Each hotel gets its own admin login to manage rooms, reservations, and operations.') }}</p>
          <div class="hd-quick">
            <a class="is-primary" href="{{ route('admin.hotels.create') }}"><i class="fa fa-plus"></i> {{ __('Create Hotel Account') }}</a>
            <a href="{{ route('admin.hotels.index') }}"><i class="fa fa-building"></i> {{ __('View All Hotels') }}</a>
            <a href="{{ route('admin.payments.index', ['status' => 'overdue']) }}"><i class="fa fa-exclamation-triangle"></i> {{ __('Overdue payments') }}</a>
            <a href="{{ route('admin.usage.index') }}"><i class="fa fa-heartbeat"></i> {{ __('Usage Monitor') }}</a>
            <a href="{{ route('admin.plans.index') }}"><i class="fa fa-credit-card"></i> {{ __('Plans') }}</a>
            <a href="{{ route('admin.payments.index') }}"><i class="fa fa-money"></i> {{ __('Payments') }}</a>
            <a href="{{ route('admin.reports.index') }}"><i class="fa fa-bar-chart"></i> {{ __('Reports') }}</a>
            <a href="{{ route('admin.activity-logs.index') }}"><i class="fa fa-history"></i> {{ __('Activity Logs') }}</a>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="hd-panel">
        <div class="hd-panel__head">
          <h3>{{ __('Ops shortcuts') }}</h3>
        </div>
        <div class="hd-panel__body">
          <ul class="hd-shortcuts">
            <li><a href="{{ route('admin.support-tickets.create') }}"><i class="fa fa-plus-circle"></i> {{ __('New support ticket') }}</a></li>
            <li><a href="{{ route('admin.demo-leads.create') }}"><i class="fa fa-user-plus"></i> {{ __('Add demo lead') }}</a></li>
            <li><a href="{{ route('admin.reports.funnel') }}"><i class="fa fa-filter"></i> {{ __('Registration Funnel') }}</a></li>
            <li><a href="{{ route('admin.reports.regional') }}"><i class="fa fa-map-marker"></i> {{ __('Regional Report') }}</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
@endsection
