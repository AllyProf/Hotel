@php
  $hotelName = $hotel->display_name ?: $hotel->name;
  $addressLine = trim(collect([$hotel->address, $hotel->city, $hotel->state])->filter()->implode(', '));
  $country = trim((string) ($hotel->country ?: 'Tanzania'));
  $copyrightPlace = trim(collect([$addressLine !== '' ? $addressLine : null, $country])->filter()->implode(' – '));

  $rawPhone = trim((string) ($hotel->phone ?? ''));
  $phoneCode = trim((string) ($hotel->phone_country_code ?? ''));
  if ($rawPhone !== '' && $phoneCode !== '' && ! str_starts_with($rawPhone, '+') && ! str_starts_with($rawPhone, $phoneCode)) {
    $displayPhone = trim($phoneCode.' '.$rawPhone);
  } else {
    $displayPhone = $rawPhone !== '' ? $rawPhone : $phoneCode;
  }
  $waDigits = preg_replace('/\D+/', '', $displayPhone);
  $mapsUrl = trim((string) ($hotel->google_maps_url ?? ''));
  if ($mapsUrl === '' && $addressLine !== '') {
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($addressLine.($country !== '' ? ', '.$country : ''));
  }

  $footerLocations = $beSettings['footer_locations'] ?? null;
  if (! is_array($footerLocations) || $footerLocations === []) {
    $footerLocations = [
      'Moshi Town Center – 5 Mins',
      'Kilimanjaro Int. Airport – 45 Mins',
      'Marangu Gate (Kili) – 30 Mins',
      'Moshi Airport – 10 Mins',
      'Machame Gate – 40 Mins',
    ];
  }

  $siteFallback = 'https://primelandhotel.com/#';
  $social = [
    [
      'key' => 'instagram',
      'label' => 'Instagram',
      'icon' => 'fa-instagram',
      'class' => 'is-instagram',
      'url' => $beSettings['social_instagram']
        ?? 'https://www.instagram.com/primeland_hotel?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',
    ],
    [
      'key' => 'whatsapp',
      'label' => 'WhatsApp',
      'icon' => 'fa-whatsapp',
      'class' => 'is-whatsapp',
      'url' => ($beSettings['social_whatsapp'] ?? null) ?: ($waDigits !== '' ? 'https://wa.me/'.$waDigits : null),
    ],
    [
      'key' => 'facebook',
      'label' => 'Facebook',
      'icon' => 'fa-facebook',
      'class' => 'is-facebook',
      'url' => $beSettings['social_facebook'] ?? $siteFallback,
    ],
    [
      'key' => 'twitter',
      'label' => 'Twitter',
      'icon' => 'fa-twitter',
      'class' => 'is-twitter',
      'url' => $beSettings['social_twitter'] ?? $siteFallback,
    ],
    [
      'key' => 'youtube',
      'label' => 'YouTube',
      'icon' => 'fa-youtube-play',
      'class' => 'is-youtube',
      'url' => $beSettings['social_youtube'] ?? $siteFallback,
    ],
    [
      'key' => 'linkedin',
      'label' => 'LinkedIn',
      'icon' => 'fa-linkedin',
      'class' => 'is-linkedin',
      'url' => $beSettings['social_linkedin'] ?? $siteFallback,
    ],
  ];

  $bookHome = route('book.show', $publicSlug);
@endphp

<footer class="be-site-footer" id="contact">
  <div class="be-wrap be-site-footer__inner">
    <div class="be-site-footer__grid">
      <div class="be-site-footer__col">
        <h3 class="be-site-footer__title">{{ __('Prime Location') }}</h3>
        <span class="be-site-footer__rule" aria-hidden="true"></span>
        <ul class="be-site-footer__list">
          @foreach($footerLocations as $item)
            <li>{{ is_string($item) ? $item : ($item['label'] ?? '') }}</li>
          @endforeach
        </ul>
      </div>

      <div class="be-site-footer__col">
        <h3 class="be-site-footer__title">{{ __('Quick Links') }}</h3>
        <span class="be-site-footer__rule" aria-hidden="true"></span>
        <ul class="be-site-footer__list">
          <li><a href="{{ $bookHome }}">{{ __('Home') }}</a></li>
          <li><a href="{{ $bookHome }}#about">{{ __('About us') }}</a></li>
          <li><a href="{{ $bookHome }}#rooms">{{ __('Hotel') }}</a></li>
          <li><a href="{{ $bookHome }}#contact">{{ __('Contact') }}</a></li>
        </ul>
      </div>

      <div class="be-site-footer__col">
        <h3 class="be-site-footer__title">{{ __('Contact Us') }}</h3>
        <span class="be-site-footer__rule" aria-hidden="true"></span>
        <ul class="be-site-footer__list">
          @if($country !== '')
            <li>{{ $country }}</li>
          @endif
          @if($addressLine !== '')
            <li>{{ $addressLine }}</li>
          @endif
          @if($displayPhone !== '')
            <li><a href="tel:{{ preg_replace('/\s+/', '', $displayPhone) }}">{{ $displayPhone }}</a></li>
          @endif
          @if($hotel->email)
            <li><a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></li>
          @endif
        </ul>
      </div>

      <div class="be-site-footer__col">
        <h3 class="be-site-footer__title">{{ __('Digital Platforms') }}</h3>
        <span class="be-site-footer__rule" aria-hidden="true"></span>
        <div class="be-site-footer__social">
          @foreach($social as $item)
            @php $href = trim((string) ($item['url'] ?? '')); @endphp
            <a
              class="be-social {{ $item['class'] }} {{ $href === '' ? 'is-disabled' : '' }}"
              href="{{ $href !== '' ? $href : '#' }}"
              @if($href !== '') target="_blank" rel="noopener noreferrer" @endif
              aria-label="{{ $item['label'] }}"
              @if($href === '') aria-disabled="true" tabindex="-1" @endif
            >
              <i class="fa {{ $item['icon'] }}" aria-hidden="true"></i>
            </a>
          @endforeach
        </div>
      </div>
    </div>

    <div class="be-site-footer__bottom">
      <p class="be-site-footer__copy">
        © {{ now()->year }} <span>{{ $hotelName }}</span>. {{ __('All rights reserved.') }}
        @if($copyrightPlace !== '')
          | {{ $copyrightPlace }}
        @endif
      </p>
      <p class="be-site-footer__powered">
        {{ __('Powered By') }}
        <a href="https://emca.tech" target="_blank" rel="noopener noreferrer">EmCa Technologies LTD</a>
      </p>
    </div>
  </div>

  <button type="button" class="be-scroll-top" data-be-scroll-top aria-label="{{ __('Back to top') }}">
    <i class="fa fa-chevron-up" aria-hidden="true"></i>
  </button>
</footer>

<div class="be-float" aria-label="{{ __('Quick contact') }}">
  @if($waDigits !== '')
    <a class="be-float__btn be-float__btn--wa" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('WhatsApp') }}">
      <i class="fa fa-whatsapp" aria-hidden="true"></i>
    </a>
  @endif
  @if($mapsUrl !== '')
    <a class="be-float__btn be-float__btn--maps" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Open map') }}">
      <i class="fa fa-map-marker" aria-hidden="true"></i>
    </a>
  @endif
</div>
