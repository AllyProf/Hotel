<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-hotel-theme="light">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Login')) - {{ $platformAppName ?? config('app.name', 'Hotel SaaS') }}</title>
    <meta name="theme-color" content="{{ $platformBrandColor ?? '#940000' }}">
    @if(!empty($platformFaviconUrl))
      <link rel="icon" href="{{ $platformFaviconUrl }}">
    @endif
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/emca-fonts.css') }}?v=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/main.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/brand.css') }}?v=28">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/admin.css') }}?v=5">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/hotel-theme.css') }}?v=50">
    <link rel="stylesheet" type="text/css" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
      :root {
        --brand: {{ $platformBrandColor ?? '#940000' }};
        --brand-dark: {{ $platformBrandColorDark ?? '#7a0000' }};
        --hotel-auth-bg: url('{{ $platformLoginBgUrl ?: asset('panel-assets/images/login-hotel-bg.jpg') }}');
      }
    </style>
    @stack('styles')
  </head>
  <body class="auth-page">
    <div class="hotel-auth">
      <div class="hotel-auth__media" aria-hidden="true"></div>
      <div class="hotel-auth__shade" aria-hidden="true"></div>

      <div class="hotel-auth__tools" role="group" aria-label="{{ __('Language') }}">
        @foreach(config('hotel.locales', []) as $code => $label)
          @php
            $localeFlag = match ($code) {
              'en' => '🇺🇸',
              'sw' => '🇹🇿',
              default => '🌐',
            };
          @endphp
          <form method="POST" action="{{ route('locale.update', $code) }}">
            @csrf
            <button type="submit" class="hotel-auth__locale {{ app()->getLocale() === $code ? 'is-active' : '' }}">
              <span class="hotel-auth__locale-flag" aria-hidden="true">{{ $localeFlag }}</span>
              <span class="hotel-auth__locale-label">{{ __($label) }}</span>
            </button>
          </form>
        @endforeach
      </div>

      <div class="hotel-auth__stage">
        <a class="hotel-auth__wordmark" href="{{ route('home') }}">
          {{ mb_strtoupper($platformAppName ?? config('app.name', 'Hotel SaaS')) }}
        </a>

        <div class="hotel-auth__card @yield('card_class')">
          @yield('content')
        </div>
      </div>
    </div>

    <script src="{{ asset('panel-assets/js/jquery-3.2.1.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/main.js') }}"></script>
    <script src="{{ asset('panel-assets/js/plugins/sweetalert.min.js') }}"></script>
    @include('layouts.partials._flash-swal')
    @stack('scripts')
  </body>
</html>
