<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', __('Book your stay')) — {{ $hotel->display_name ?: $hotel->name }}</title>
  @php
    $beSettings = $beSettings ?? [];
    $hotelName = $hotel->display_name ?: $hotel->name;
    $publicSlug = $bookingEngine['public_slug'] ?? '';
    $bookHome = $publicSlug !== '' ? route('book.show', $publicSlug) : url('/');
    $logoUrl = $hotel->logoUrl();
    $location = trim(collect([$hotel->address, $hotel->city, $hotel->state, $hotel->country])->filter()->implode(', '));

    $rawPhone = trim((string) ($hotel->phone ?? ''));
    $phoneCode = trim((string) ($hotel->phone_country_code ?? ''));
    if ($rawPhone !== '' && $phoneCode !== '' && ! str_starts_with($rawPhone, '+') && ! str_starts_with($rawPhone, $phoneCode)) {
      $displayPhone = trim($phoneCode.' '.$rawPhone);
    } else {
      $displayPhone = $rawPhone !== '' ? $rawPhone : $phoneCode;
    }
    $telPhone = preg_replace('/\s+/', '', $displayPhone);
    $waDigits = preg_replace('/\D+/', '', $displayPhone);

    $social = array_values(array_filter([
      ['icon' => 'fa-facebook', 'label' => 'Facebook', 'url' => $beSettings['social_facebook'] ?? null],
      ['icon' => 'fa-twitter', 'label' => 'Twitter', 'url' => $beSettings['social_twitter'] ?? null],
      ['icon' => 'fa-instagram', 'label' => 'Instagram', 'url' => $beSettings['social_instagram'] ?? null],
      ['icon' => 'fa-youtube-play', 'label' => 'YouTube', 'url' => $beSettings['social_youtube'] ?? null],
      ['icon' => 'fa-whatsapp', 'label' => 'WhatsApp', 'url' => ($beSettings['social_whatsapp'] ?? null) ?: ($waDigits !== '' ? 'https://wa.me/'.$waDigits : null)],
    ], fn ($item) => trim((string) ($item['url'] ?? '')) !== ''));
    $locales = config('hotel.locales', []);
  @endphp

  <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('sona/css/bootstrap.min.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/font-awesome.min.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/elegant-icons.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/flaticon.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/owl.carousel.min.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/nice-select.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/jquery-ui.min.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/magnific-popup.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/slicknav.min.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/css/style.css') }}" type="text/css">
  <link rel="stylesheet" href="{{ asset('sona/booking-bridge.css') }}?v=8" type="text/css">
  @stack('styles')
</head>
<body>
  <a class="sona-skip" href="#sona-main">{{ __('Skip to content') }}</a>

  <div id="preloder">
    <div class="loader"></div>
  </div>

  <div class="offcanvas-menu-overlay"></div>
  <div class="canvas-open">
    <i class="icon_menu"></i>
  </div>
  <div class="offcanvas-menu-wrapper">
    <div class="canvas-close">
      <i class="icon_close"></i>
    </div>
    <div class="header-configure-area">
      @include('book.partials.locale-switch')
      <a href="{{ $bookHome }}#search" class="bk-btn">{{ __('Booking Now') }}</a>
    </div>
    <nav class="mainmenu mobile-menu">
      <ul>
        <li class="active"><a href="{{ $bookHome }}">{{ __('Home') }}</a></li>
        <li><a href="{{ $bookHome }}#rooms">{{ __('Rooms') }}</a></li>
        <li><a href="{{ $bookHome }}#about">{{ __('About Us') }}</a></li>
        <li><a href="{{ $bookHome }}#policies">{{ __('Policies') }}</a></li>
        <li><a href="{{ $bookHome }}#contact">{{ __('Contact') }}</a></li>
      </ul>
    </nav>
    <div id="mobile-menu-wrap"></div>
    @if($social !== [])
      <div class="top-social">
        @foreach($social as $item)
          <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $item['label'] }}"><i class="fa {{ $item['icon'] }}"></i></a>
        @endforeach
      </div>
    @endif
    <ul class="top-widget">
      @if($displayPhone !== '')
        <li><i class="fa fa-phone"></i> <a href="tel:{{ $telPhone }}">{{ $displayPhone }}</a></li>
      @endif
      @if($hotel->email)
        <li><i class="fa fa-envelope"></i> <a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></li>
      @endif
    </ul>
  </div>

  <header class="@yield('header_class', 'header-section')">
    <div class="top-nav">
      <div class="container">
        <div class="row">
          <div class="col-lg-6">
            <ul class="tn-left">
              @if($displayPhone !== '')
                <li><i class="fa fa-phone"></i> <a href="tel:{{ $telPhone }}">{{ $displayPhone }}</a></li>
              @endif
              @if($hotel->email)
                <li><i class="fa fa-envelope"></i> <a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></li>
              @endif
            </ul>
          </div>
          <div class="col-lg-6">
            <div class="tn-right">
              @if($social !== [])
                <div class="top-social">
                  @foreach($social as $item)
                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $item['label'] }}"><i class="fa {{ $item['icon'] }}"></i></a>
                  @endforeach
                </div>
              @endif
              <a href="{{ $bookHome }}#search" class="bk-btn">{{ __('Booking Now') }}</a>
              @include('book.partials.locale-switch')
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="menu-item">
      <div class="container">
        <div class="row">
          <div class="col-lg-3">
            <div class="logo">
              <a href="{{ $bookHome }}">
                @if($logoUrl)
                  <img src="{{ $logoUrl }}" alt="{{ $hotelName }}">
                @else
                  <span class="sona-wordmark">{{ $hotelName }}</span>
                @endif
              </a>
            </div>
          </div>
          <div class="col-lg-9">
            <div class="nav-menu">
              <nav class="mainmenu">
                <ul>
                  <li class="active"><a href="{{ $bookHome }}">{{ __('Home') }}</a></li>
                  <li><a href="{{ $bookHome }}#rooms">{{ __('Rooms') }}</a></li>
                  <li><a href="{{ $bookHome }}#about">{{ __('About Us') }}</a></li>
                  <li><a href="{{ $bookHome }}#policies">{{ __('Policies') }}</a></li>
                  <li><a href="{{ $bookHome }}#contact">{{ __('Contact') }}</a></li>
                </ul>
              </nav>
              <div class="nav-right search-switch" role="button" tabindex="0" aria-label="{{ __('Search rooms') }}">
                <i class="icon_search"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>

  @if(session('success') || (isset($errors) && $errors->any()))
    <div class="container sona-flash">
      @if(session('success'))
        <div class="sona-alert sona-alert--ok">{{ session('success') }}</div>
      @endif
      @if(isset($errors) && $errors->any())
        <div class="sona-alert sona-alert--err">
          <ul>
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>
  @endif

  <main id="sona-main">
    @yield('content')
  </main>

  <footer class="footer-section" id="@yield('footer_id', 'contact')">
    <div class="container">
      <div class="footer-text">
        <div class="row">
          <div class="col-lg-4">
            <div class="ft-about">
              <div class="logo">
                <a href="{{ $bookHome }}">
                  @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $hotelName }}">
                  @else
                    <span class="sona-footer-name">{{ $hotelName }}</span>
                  @endif
                </a>
              </div>
              <p>{{ __('Book direct and keep your stay with :hotel.', ['hotel' => $hotelName]) }}</p>
              @if($social !== [])
                <div class="fa-social">
                  @foreach($social as $item)
                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $item['label'] }}"><i class="fa {{ $item['icon'] }}"></i></a>
                  @endforeach
                </div>
              @endif
            </div>
          </div>
          <div class="col-lg-3 offset-lg-1">
            <div class="ft-contact">
              <h6>{{ __('Contact Us') }}</h6>
              <ul>
                @if($displayPhone !== '')
                  <li><a href="tel:{{ $telPhone }}">{{ $displayPhone }}</a></li>
                @endif
                @if($hotel->email)
                  <li><a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></li>
                @endif
                @if($location !== '')
                  <li>{{ $location }}</li>
                @endif
              </ul>
            </div>
          </div>
          <div class="col-lg-3 offset-lg-1">
            <div class="ft-contact">
              <h6>{{ __('Quick Links') }}</h6>
              <ul>
                <li><a href="{{ $bookHome }}">{{ __('Home') }}</a></li>
                <li><a href="{{ $bookHome }}#rooms">{{ __('Rooms') }}</a></li>
                <li><a href="{{ $bookHome }}#policies">{{ __('Policies') }}</a></li>
                <li><a href="{{ $bookHome }}#search">{{ __('Book now') }}</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="copyright-option">
      <div class="container">
        <div class="row">
          <div class="col-lg-7">
            <ul>
              <li><a href="{{ $bookHome }}#contact">{{ __('Contact') }}</a></li>
              <li><a href="{{ $bookHome }}#policies">{{ __('Policies') }}</a></li>
              <li><a href="{{ $bookHome }}#rooms">{{ __('Rooms') }}</a></li>
            </ul>
          </div>
          <div class="col-lg-5">
            <div class="co-text">
              <p>
                Copyright &copy; {{ now()->year }} {{ $hotelName }}. {{ __('All rights reserved.') }}
                | {{ __('This template is made with') }} <i class="fa fa-heart" aria-hidden="true"></i> {{ __('by') }} <a href="https://colorlib.com" target="_blank" rel="noopener noreferrer">Colorlib</a>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </footer>

  <div class="search-model">
    <div class="h-100 d-flex align-items-center justify-content-center">
      <div class="search-close-switch"><i class="icon_close"></i></div>
      <form class="search-model-form" id="sona-room-search" action="{{ $bookHome }}#rooms">
        <input type="search" id="search-input" name="q" placeholder="{{ __('Search rooms') }}" autocomplete="off">
      </form>
    </div>
  </div>

  <script src="{{ asset('sona/js/jquery-3.3.1.min.js') }}"></script>
  <script src="{{ asset('sona/js/bootstrap.min.js') }}"></script>
  <script src="{{ asset('sona/js/jquery.magnific-popup.min.js') }}"></script>
  <script src="{{ asset('sona/js/jquery.nice-select.min.js') }}"></script>
  <script src="{{ asset('sona/js/jquery-ui.min.js') }}"></script>
  <script src="{{ asset('sona/js/jquery.slicknav.js') }}"></script>
  <script src="{{ asset('sona/js/owl.carousel.min.js') }}"></script>
  <script src="{{ asset('sona/js/main.js') }}"></script>
  <script>
    jQuery(function ($) {
      $('.offcanvas-menu-wrapper').on('click', 'a', function () {
        $('.offcanvas-menu-wrapper').removeClass('show-offcanvas-menu-wrapper');
        $('.offcanvas-menu-overlay').removeClass('active');
      });
    });
  </script>
  @stack('scripts')
</body>
</html>
