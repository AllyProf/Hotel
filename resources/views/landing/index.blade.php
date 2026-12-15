<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $appName }} — {{ __('Hotel operations, booking & guest experience') }}</title>
  <meta name="description" content="{{ __('Run front desk, rooms, rates, channel manager and your booking site from one calm hotel system.') }}">
  <meta name="theme-color" content="{{ $brandColor }}">
  @if($logoUrl)
    <link rel="icon" href="{{ $logoUrl }}">
  @endif
  <link rel="stylesheet" href="{{ asset('assets/css/emca-fonts.css') }}?v=1">
  <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v=8">
  <style>
    :root {
      --lp-brand: {{ $brandColor }};
      --lp-brand-dark: {{ $brandDark }};
      --lp-hero-image: url('{{ $heroBg }}');
    }
  </style>
</head>
<body class="lp-body">
  @php
    $brandParts = preg_split('/\s+/', trim((string) $appName), 2) ?: [];
    $brandLead = $brandParts[0] ?? $appName;
    $brandRest = $brandParts[1] ?? '';
  @endphp
  <header class="lp-nav">
    <div class="lp-wrap lp-nav__inner">
      <a class="lp-brand" href="{{ route('home') }}">
        <span class="lp-brand__mark {{ $logoUrl ? 'has-logo' : '' }}">
          @if($logoUrl)
            <img src="{{ $logoUrl }}?v=8" alt="{{ $appName }}">
          @else
            {{ mb_strtoupper(mb_substr($brandLead, 0, 1)) }}
          @endif
        </span>
        <span class="lp-brand__name">
          <span class="lp-brand__lockup">{{ $brandLead }}</span>
          @if($brandRest !== '')
            <span class="lp-brand__product">{{ $brandRest }}</span>
          @endif
        </span>
      </a>

      <nav class="lp-nav__links" aria-label="{{ __('Page') }}">
        <a href="#how">{{ __('How it works') }}</a>
        <a href="#modules">{{ __('Modules') }}</a>
        <a href="#product">{{ __('Product') }}</a>
        <a href="#demo">{{ __('Demo') }}</a>
      </nav>

      <div class="lp-nav__actions">
        <div class="lp-locales" role="group" aria-label="{{ __('Language') }}">
          @foreach($locales as $code => $label)
            <form method="POST" action="{{ route('locale.update', $code) }}">
              @csrf
              <button type="submit" class="{{ app()->getLocale() === $code ? 'is-active' : '' }}">{{ strtoupper($code) }}</button>
            </form>
          @endforeach
        </div>
        <a class="lp-btn lp-btn--ghost" href="{{ route('login') }}">{{ __('Sign in') }}</a>
        <a class="lp-btn lp-btn--light" href="#demo">{{ __('Request a demo') }}</a>
      </div>
    </div>
  </header>

  <section class="lp-hero">
    <div class="lp-hero__media" aria-hidden="true"></div>
    <div class="lp-wrap lp-hero__content">
      <h1 class="lp-hero__title">{{ __('Your whole hotel, run from one place.') }}</h1>
      <p class="lp-hero__lead">{{ __('Front desk, rooms, rates, channel manager and your public booking site — one calm system for every property.') }}</p>
      <div class="lp-hero__cta">
        <a class="lp-btn lp-btn--light" href="#demo">{{ __('Request a demo') }}</a>
        <a class="lp-btn lp-btn--ghost" href="{{ route('login') }}">{{ __('Sign in') }}</a>
      </div>
    </div>
  </section>

  <section class="lp-section lp-section--white" id="how">
    <div class="lp-wrap">
      <div class="lp-section__head lp-reveal">
        <p class="lp-kicker">{{ __('How it works') }}</p>
        <h2 class="lp-h2">{{ __('One flow, from first inquiry to checkout.') }}</h2>
        <p class="lp-lead">{{ __('Set up the property once. Sell every night. Keep the desk and house team in sync.') }}</p>
      </div>
      <div class="lp-flow lp-reveal">
        <article class="lp-flow__item">
          <span class="lp-flow__num">01</span>
          <h3 class="lp-flow__title">{{ __('Set up') }}</h3>
          <p class="lp-flow__text">{{ __('Add rooms, rates, house rules and staff roles for your hotel in minutes.') }}</p>
        </article>
        <article class="lp-flow__item">
          <span class="lp-flow__num">02</span>
          <h3 class="lp-flow__title">{{ __('Sell') }}</h3>
          <p class="lp-flow__text">{{ __('Open your booking site and connect OTAs through the channel manager.') }}</p>
        </article>
        <article class="lp-flow__item">
          <span class="lp-flow__num">03</span>
          <h3 class="lp-flow__title">{{ __('Host') }}</h3>
          <p class="lp-flow__text">{{ __('Check guests in, folio charges, house-keeping and late checkout from one desk.') }}</p>
        </article>
        <article class="lp-flow__item">
          <span class="lp-flow__num">04</span>
          <h3 class="lp-flow__title">{{ __('Grow') }}</h3>
          <p class="lp-flow__text">{{ __('Watch occupancy, payments and usage — then add branches when you are ready.') }}</p>
        </article>
      </div>
    </div>
  </section>

  <section class="lp-section" id="modules">
    <div class="lp-wrap">
      <div class="lp-section__head lp-reveal">
        <p class="lp-kicker">{{ __('Modules') }}</p>
        <h2 class="lp-h2">{{ __('Everything your hotel team already does — connected.') }}</h2>
        <p class="lp-lead">{{ __('No separate apps for the desk, the house, and the website. One login, one source of truth.') }}</p>
      </div>
      <div class="lp-rail lp-reveal">
        <div class="lp-rail__row">
          <h3 class="lp-rail__name">{{ __('PMS') }}</h3>
          <p class="lp-rail__text">{{ __('Reservations, arrivals, in-house guests, folios, and checkout — built for a busy front desk.') }}</p>
        </div>
        <div class="lp-rail__row">
          <h3 class="lp-rail__name">{{ __('Booking site') }}</h3>
          <p class="lp-rail__text">{{ __('Your brand, your rates, your rooms — a public booking page guests can use without calling the desk.') }}</p>
        </div>
        <div class="lp-rail__row">
          <h3 class="lp-rail__name">{{ __('Channel manager') }}</h3>
          <p class="lp-rail__text">{{ __('Map rooms and rates to OTAs once, then push availability without juggling spreadsheets.') }}</p>
        </div>
        <div class="lp-rail__row">
          <h3 class="lp-rail__name">{{ __('House & stores') }}</h3>
          <p class="lp-rail__text">{{ __('Housekeeping, lost & found, bar and store requests so operations stay with the property — not in chat.') }}</p>
        </div>
      </div>

      @if($hotelsCount > 0)
        <div class="lp-proof lp-reveal">
          <div class="lp-proof__value">{{ number_format($hotelsCount) }}</div>
          <p class="lp-proof__text">{{ __('hotel accounts already running on :app — from boutique stays to multi-branch properties.', ['app' => $appName]) }}</p>
        </div>
      @endif
    </div>
  </section>

  <section class="lp-section lp-section--white" id="product">
    <div class="lp-wrap">
      <div class="lp-feature lp-reveal">
        <div class="lp-feature__copy">
          <p class="lp-kicker">{{ __('Front desk') }}</p>
          <h2 class="lp-h2">{{ __('Property ops without the spreadsheet chaos.') }}</h2>
          <p class="lp-lead">{{ __('Everything your team touches daily lives in one place — so night audit, store requests and guest messages stop living in chat threads.') }}</p>
          <ul class="lp-list">
            <li>{{ __('PMS: reservations, in-house, check-in and checkout') }}</li>
            <li>{{ __('Roles and permissions for desk, house and managers') }}</li>
            <li>{{ __('Guest history and folio charges in one stay view') }}</li>
          </ul>
        </div>
        <div class="lp-feature__visual" role="img" aria-label="{{ __('Hotel operations preview') }}"></div>
      </div>
    </div>
  </section>

  <section class="lp-section">
    <div class="lp-wrap">
      <div class="lp-feature lp-feature--flip lp-reveal">
        <div class="lp-feature__copy">
          <p class="lp-kicker">{{ __('Sell direct') }}</p>
          <h2 class="lp-h2">{{ __('A booking site that matches your rates — not someone else’s.') }}</h2>
          <p class="lp-lead">{{ __('Publish rooms and rate plans with your brand. Keep OTA channels mapped so inventory stays honest across the board.') }}</p>
          <ul class="lp-list">
            <li>{{ __('Booking engine with your brand and rates') }}</li>
            <li>{{ __('Channel manager mapping for OTAs') }}</li>
            <li>{{ __('English and Kiswahili ready for local guests') }}</li>
          </ul>
        </div>
        <div class="lp-feature__visual lp-feature__visual--alt" role="img" aria-label="{{ __('Booking site preview') }}"></div>
      </div>
    </div>
  </section>

  <section class="lp-section lp-section--ink" id="who">
    <div class="lp-wrap">
      <div class="lp-section__head lp-reveal">
        <p class="lp-kicker">{{ __('Who it is for') }}</p>
        <h2 class="lp-h2">{{ __('Built for real hotel teams in East Africa.') }}</h2>
        <p class="lp-lead">{{ __('Whether you run one boutique property or several branches, the same system scales with you.') }}</p>
      </div>
      <div class="lp-audience lp-reveal">
        <article class="lp-audience__item">
          <h3 class="lp-audience__title">{{ __('Boutique & city hotels') }}</h3>
          <p class="lp-audience__text">{{ __('Keep the desk lean: one system for stays, guests and payments.') }}</p>
        </article>
        <article class="lp-audience__item">
          <h3 class="lp-audience__title">{{ __('Multi-branch groups') }}</h3>
          <p class="lp-audience__text">{{ __('Share plans and standards across branches without losing each property’s identity.') }}</p>
        </article>
        <article class="lp-audience__item">
          <h3 class="lp-audience__title">{{ __('Owners & GMs') }}</h3>
          <p class="lp-audience__text">{{ __('See occupancy, billing and usage without chasing reports from every department.') }}</p>
        </article>
      </div>
    </div>
  </section>

  <section class="lp-section lp-section--white" id="demo">
    <div class="lp-wrap">
      <div class="lp-demo">
        <div class="lp-reveal">
          <p class="lp-kicker">{{ __('Get started') }}</p>
          <h2 class="lp-h2">{{ __('Tell us about your property.') }}</h2>
          <p class="lp-lead">{{ __('Share a few details and we will set up a walkthrough with your team — no long forms, no pressure.') }}</p>
          @if($supportEmail || $supportPhone)
            <p class="lp-lead" style="margin-top:1rem;">
              {{ __('Prefer to talk now?') }}
              @if($supportEmail)
                <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
              @endif
              @if($supportEmail && $supportPhone) · @endif
              @if($supportPhone)
                <a href="tel:{{ preg_replace('/\s+/', '', $supportPhone) }}">{{ $supportPhone }}</a>
              @endif
            </p>
          @endif
        </div>

        <form class="lp-form lp-reveal" method="POST" action="{{ route('landing.demo') }}">
          @csrf
          @if(session('demo_success'))
            <div class="lp-alert">{{ session('demo_success') }}</div>
          @endif

          <div class="lp-form__row lp-form__row--2">
            <div class="lp-field">
              <label for="name">{{ __('Your name') }}</label>
              <input id="name" type="text" name="name" value="{{ old('name') }}" class="{{ $errors->has('name') ? 'is-invalid' : '' }}" required>
              @error('name')<div class="lp-error">{{ $message }}</div>@enderror
            </div>
            <div class="lp-field">
              <label for="email">{{ __('Work email') }}</label>
              <input id="email" type="email" name="email" value="{{ old('email') }}" class="{{ $errors->has('email') ? 'is-invalid' : '' }}" required>
              @error('email')<div class="lp-error">{{ $message }}</div>@enderror
            </div>
          </div>

          <div class="lp-form__row lp-form__row--2">
            <div class="lp-field">
              <label for="phone">{{ __('Phone') }}</label>
              <input id="phone" type="text" name="phone" value="{{ old('phone') }}">
            </div>
            <div class="lp-field">
              <label for="hotel_name">{{ __('Hotel name') }}</label>
              <input id="hotel_name" type="text" name="hotel_name" value="{{ old('hotel_name') }}" class="{{ $errors->has('hotel_name') ? 'is-invalid' : '' }}" required>
              @error('hotel_name')<div class="lp-error">{{ $message }}</div>@enderror
            </div>
          </div>

          <div class="lp-form__row lp-form__row--2">
            <div class="lp-field">
              <label for="city">{{ __('City') }}</label>
              <input id="city" type="text" name="city" value="{{ old('city') }}">
            </div>
            <div class="lp-field">
              <label for="country">{{ __('Country') }}</label>
              <input id="country" type="text" name="country" value="{{ old('country') }}">
            </div>
          </div>

          <div class="lp-field">
            <label for="notes">{{ __('What do you want to solve?') }}</label>
            <textarea id="notes" name="notes" rows="3" placeholder="{{ __('e.g. OTA sync, front desk folios, multi-branch…') }}">{{ old('notes') }}</textarea>
          </div>

          <div class="lp-form__actions">
            <button class="lp-btn lp-btn--solid" type="submit">{{ __('Request a demo') }}</button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <footer class="lp-footer">
    <div class="lp-wrap">
      <div class="lp-footer__inner">
        <div>
          <div class="lp-footer__brand">
            <span class="lp-brand__lockup">{{ $brandLead }}</span>
            @if($brandRest !== '')
              <span class="lp-brand__product">{{ $brandRest }}</span>
            @endif
          </div>
          <p class="lp-footer__blurb">{{ __('Hotel operations, booking and guest experience — in one place.') }}</p>
        </div>
        <div>
          <p class="lp-footer__label">{{ __('Explore') }}</p>
          <div class="lp-footer__links">
            <a href="#how">{{ __('How it works') }}</a>
            <a href="#modules">{{ __('Modules') }}</a>
            <a href="#demo">{{ __('Request a demo') }}</a>
          </div>
        </div>
        <div>
          <p class="lp-footer__label">{{ __('Account') }}</p>
          <div class="lp-footer__links">
            <a href="{{ route('login') }}">{{ __('Staff sign in') }}</a>
            @if($supportEmail)
              <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
            @endif
            @if($supportPhone)
              <a href="tel:{{ preg_replace('/\s+/', '', $supportPhone) }}">{{ $supportPhone }}</a>
            @endif
          </div>
        </div>
      </div>
      <div class="lp-footer__copy">© {{ date('Y') }} {{ $appName }}</div>
    </div>
  </footer>

  <script>
    (function () {
      var nodes = document.querySelectorAll('.lp-reveal');
      if (!('IntersectionObserver' in window) || !nodes.length) {
        nodes.forEach(function (el) { el.classList.add('is-in'); });
        return;
      }
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-in');
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.14, rootMargin: '0px 0px -8% 0px' });
      nodes.forEach(function (el) { io.observe(el); });
    })();
  </script>
</body>
</html>
