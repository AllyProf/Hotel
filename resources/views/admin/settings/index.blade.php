@extends('layouts.app')

@section('title', __('Platform Settings'))

@push('styles')
  <style>
    .hotel-settings-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      border-bottom: 2px solid rgba(0,0,0,.08);
      margin-bottom: 20px;
      padding-bottom: 0;
    }
    .hotel-settings-tabs a {
      padding: 10px 16px;
      color: #333;
      font-weight: 600;
      border-bottom: 3px solid transparent;
      margin-bottom: -2px;
      text-decoration: none;
    }
    .hotel-settings-tabs a.active {
      color: var(--brand, #940000);
      border-bottom-color: var(--brand, #940000);
    }
    .settings-section-title {
      font-weight: 700;
      margin: 20px 0 12px;
      padding-bottom: 6px;
      border-bottom: 1px solid rgba(0,0,0,.08);
    }
    .settings-save-bar {
      position: sticky;
      bottom: 0;
      background: #fff;
      border-top: 1px solid rgba(0,0,0,.1);
      padding: 14px 0;
      margin-top: 20px;
      z-index: 5;
    }
    html[data-hotel-theme="dark"] .hotel-settings-tabs a { color: var(--hotel-dark-text, #eef1f4); }
    html[data-hotel-theme="dark"] .hotel-settings-tabs a.active { color: #f3c1c1; }
    html[data-hotel-theme="dark"] .settings-save-bar {
      background: var(--hotel-dark-surface, #1b1f24);
      border-top-color: var(--hotel-dark-border, rgba(255,255,255,.12));
    }
    html[data-hotel-theme="dark"] .cm-test-response { color: var(--hotel-dark-muted, #a7b0ba); }
    .brand-preview {
      width: 48px;
      height: 48px;
      border-radius: 8px;
      border: 1px solid rgba(0,0,0,.08);
    }
    .hotel-start-step {
      display: flex;
      gap: 14px;
      align-items: flex-start;
      padding: 14px 0;
      border-bottom: 1px solid rgba(0, 0, 0, 0.06);
    }
    .hotel-start-step:last-child { border-bottom: 0; padding-bottom: 0; }
    .hotel-start-step__num {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: var(--brand, #940000);
      color: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      flex: 0 0 32px;
    }
    .cm-test-pass { color: var(--brand, #940000); font-weight: 700; }
    .cm-test-fail { color: var(--brand-dark, #7a0000); font-weight: 700; }
    .cm-test-response { font-size: 12px; color: #666; max-width: 420px; word-break: break-word; }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-cog"></i> {{ __('Platform Settings') }}</h1>
      <p>{{ __('Configure product-wide branding, security, communications, and defaults') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Settings') }}</li>
    </ul>
  </div>

  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-body">
          <nav class="hotel-settings-tabs">
            @foreach($tabs as $key => $label)
              <a href="{{ route('admin.settings.index', ['tab' => $key]) }}" class="{{ $tab === $key ? 'active' : '' }}">{{ __($label) }}</a>
            @endforeach
          </nav>

          @include('admin.settings.partials.tab-'.$tab)
        </div>
      </div>
    </div>
  </div>
@endsection
