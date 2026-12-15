<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-hotel-theme="light" data-sidebar-style="charcoal">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('Hotel SaaS Management System') }}">
    <title>@yield('title', __('Dashboard')) - {{ $platformAppName ?? config('app.name', 'Hotel SaaS') }}</title>
    @if(!empty($platformFaviconUrl))
      <link rel="icon" href="{{ $platformFaviconUrl }}">
    @endif
    <script>
      (function () {
        try {
          var m = document.cookie.match(/(?:^|; )theme=([^;]*)/);
          var theme = m ? decodeURIComponent(m[1]) : 'light';
          var applied = theme === 'auto'
            ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
            : (theme === 'dark' ? 'dark' : 'light');
          document.documentElement.setAttribute('data-hotel-theme', applied);

          var manual = document.cookie.match(/(?:^|; )sidebar_manual=([^;]*)/);
          var s = document.cookie.match(/(?:^|; )sidebar_style=([^;]*)/);
          var stored = s ? decodeURIComponent(s[1]) : null;
          var sidebar;
          if (manual && decodeURIComponent(manual[1]) === '1' && (stored === 'white' || stored === 'charcoal')) {
            sidebar = stored;
          } else {
            // System default: charcoal sidebar
            sidebar = 'charcoal';
          }
          document.documentElement.setAttribute('data-sidebar-style', sidebar);
        } catch (e) {}
      })();
    </script>
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/emca-fonts.css') }}?v=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/main.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/brand.css') }}?v=26">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/admin.css') }}?v=5">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/hotel-soft.css') }}?v=2">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/hotel-theme.css') }}?v=49">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/sweetalert2.min.css') }}">
    <link rel="stylesheet" type="text/css" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
      :root {
        --brand: {{ $platformBrandColor ?? '#940000' }};
        --brand-dark: {{ $platformBrandColorDark ?? '#7a0000' }};
        --brand-soft: color-mix(in srgb, {{ $platformBrandColor ?? '#940000' }} 12%, transparent);
        --brand-border: color-mix(in srgb, {{ $platformBrandColor ?? '#940000' }} 22%, transparent);
        --primary: {{ $platformBrandColor ?? '#940000' }};
        --sv-brand: {{ $platformBrandColor ?? '#940000' }};
        --sv-brand-dark: {{ $platformBrandColorDark ?? '#7a0000' }};
      }
    </style>
    @stack('styles')
  </head>
  <body class="app sidebar-mini rtl{{ auth()->user()->isPlatformOwner() ? ' platform-owner' : '' }}" data-hotel-layout="panel">
    @include('layouts.partials._header')
    @include(auth()->user()->isPlatformOwner() ? 'layouts.partials._sidebar' : 'layouts.partials._sidebar-hotel')

    <main class="app-content">
      @if(session()->has('impersonate_original_user'))
        <div class="alert alert-warning d-flex justify-content-between align-items-center mb-4 flex-wrap">
          <div class="mb-2 mb-md-0">
            <i class="fa fa-user-secret mr-2"></i>
            {!! __('You are impersonating <strong>:name</strong>.', ['name' => e(auth()->user()->hotel?->name ?? auth()->user()->name)]) !!}
          </div>
          <form action="{{ route('stop-impersonating') }}" method="POST" class="js-swal-confirm">
            @csrf
            <button type="submit" class="btn btn-sm btn-dark"
              data-title="{{ __('Stop impersonating?') }}"
              data-text="{{ __('You will return to the platform owner account.') }}"
              data-confirm="{{ __('Switch back') }}"
              data-cancel="{{ __('Stay here') }}">
              <i class="fa fa-arrow-left mr-1"></i> {{ __('Switch Back to Platform Owner') }}
            </button>
          </form>
        </div>
      @endif
      @yield('content')
    </main>

    <script src="{{ asset('panel-assets/js/jquery-3.2.1.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/main.js') }}"></script>
    <script src="{{ asset('panel-assets/js/plugins/sweetalert.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/plugins/sweetalert2.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/app-alerts.js') }}?v=2"></script>
    <script src="{{ asset('assets/js/hotel-soft.js') }}?v=2"></script>
    <script src="{{ asset('assets/js/hotel-theme.js') }}?v=5"></script>
    <script src="{{ asset('assets/js/hotel-sidebar.js') }}?v=5"></script>
    <script src="{{ asset('assets/js/hotel-global-search.js') }}?v=3"></script>
    <script src="{{ asset('assets/js/hotel-header-clock.js') }}?v=1"></script>
    @include('layouts.partials._flash-swal')
    @stack('scripts')
  </body>
</html>
