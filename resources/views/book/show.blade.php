@extends('layouts.booking-public')

@section('title', __('Book your stay'))

@section('content')
  @php
    $hotelName = $hotel->display_name ?: $hotel->name;
    $location = trim(collect([$hotel->city, $hotel->state, $hotel->country])->filter()->implode(', '));
    $addChildren = (bool) ($beSettings['add_children'] ?? false);
    $showTimes = (bool) ($beSettings['show_arrival_departure_time'] ?? false);
    $heroMinWidth = (int) config('hotel_booking_engine.photos.hero_min_width', 1600);
    $allPhotos = collect($offers)->flatMap(fn ($offer) => collect($offer['photos'] ?? []))->filter(fn ($photo) => ($photo['url'] ?? '') !== '');
    if ($allPhotos->isEmpty()) {
      $allPhotos = collect($offers)->flatMap(function ($offer) {
        return collect($offer['photo_urls'] ?? [])->filter()->map(fn ($url) => [
          'url' => $url,
          'width' => 0,
          'height' => 0,
          'bytes' => 0,
        ]);
      });
    }
    $rankedPhotos = $allPhotos
      ->unique('url')
      ->sortByDesc(fn ($photo) => max(
        ((int) ($photo['width'] ?? 0)) * ((int) ($photo['height'] ?? 0)),
        (int) ($photo['bytes'] ?? 0)
      ))
      ->values();
    $heroPool = $rankedPhotos->filter(fn ($photo) => (int) ($photo['width'] ?? 0) >= $heroMinWidth);
    if ($heroPool->isEmpty()) {
      $heroPool = $rankedPhotos;
    }
    $slides = $heroPool->pluck('url')->filter()->unique()->take(5)->values();
    if ($slides->isEmpty()) {
      $slides = collect([
        asset('sona/img/hero/hero-1.jpg'),
        asset('sona/img/hero/hero-2.jpg'),
        asset('sona/img/hero/hero-3.jpg'),
      ]);
    }
    $aboutPhotos = $slides->take(2)->values();
    while ($aboutPhotos->count() < 2) {
      $aboutPhotos->push(asset('sona/img/about/about-'.($aboutPhotos->count() + 1).'.jpg'));
    }
    $showcase = collect($offers)->take(4)->values();
    $showcaseCol = [1 => 'col-12', 2 => 'col-md-6', 3 => 'col-md-6 col-lg-4', 4 => 'col-md-6 col-lg-3'][$showcase->count()] ?? 'col-md-6 col-lg-3';
    $gallery = collect($offers)->flatMap(function ($offer) {
      return collect($offer['photo_urls'] ?? [])->filter()->map(fn ($url) => [
        'url' => $url,
        'name' => $offer['name'],
      ]);
    })->unique('url')->take(8)->values();
    $serviceIcons = [
      'wifi' => 'flaticon-029-wifi',
      'king_bed' => 'flaticon-026-bed',
      'double_bed' => 'flaticon-026-bed',
      'parking' => 'flaticon-036-parking',
      'breakfast' => 'flaticon-002-breakfast',
      'coffee' => 'flaticon-005-tea',
      'ac' => 'flaticon-003-air-conditioner',
      'minibar' => 'flaticon-012-cocktail',
      'tv' => 'flaticon-019-television',
      'iron' => 'flaticon-018-iron',
      'hottub' => 'flaticon-030-bathtub',
      'spa' => 'flaticon-024-towel',
      'gym' => 'flaticon-006-dumbbell',
      'safe' => 'flaticon-013-safety-box',
      'pool' => 'flaticon-007-swimming-pool',
      'nosmoking' => 'flaticon-011-no-smoking',
      'laundry' => 'flaticon-016-washing-machine',
      'concierge' => 'flaticon-014-ring-bell',
      'bathroom' => 'flaticon-037-sink',
      'hairdryer' => 'flaticon-023-hair-dryer',
      'kettle' => 'flaticon-005-tea',
      'balcony' => 'flaticon-017-sunbed',
    ];
    $services = collect($offers)
      ->flatMap(fn ($offer) => $offer['amenities'] ?? [])
      ->unique('key')
      ->reject(fn ($item) => in_array($item['key'] ?? '', ['guests', 'size'], true))
      ->take(6)
      ->map(function ($item) use ($serviceIcons) {
        $item['flaticon'] = $serviceIcons[$item['key'] ?? ''] ?? 'flaticon-038-five-stars';

        return $item;
      })
      ->values();
    $addressLine = trim(collect([$hotel->address, $hotel->city, $hotel->state, $hotel->country])->filter()->implode(', '));
    $rawPhone = trim((string) ($hotel->phone ?? ''));
    $phoneCode = trim((string) ($hotel->phone_country_code ?? ''));
    if ($rawPhone !== '' && $phoneCode !== '' && ! str_starts_with($rawPhone, '+') && ! str_starts_with($rawPhone, $phoneCode)) {
      $displayPhone = trim($phoneCode.' '.$rawPhone);
    } else {
      $displayPhone = $rawPhone !== '' ? $rawPhone : $phoneCode;
    }
    $telPhone = preg_replace('/\s+/', '', $displayPhone);
    $mapQuery = ($hotel->latitude && $hotel->longitude)
      ? $hotel->latitude.','.$hotel->longitude
      : $addressLine;
    $mapSrc = $mapQuery !== ''
      ? 'https://maps.google.com/maps?q='.rawurlencode((string) $mapQuery).'&z=15&output=embed'
      : null;
    $guestSettings = is_array($hotel->settings?->guest ?? null) ? $hotel->settings->guest : [];
    $welcome = trim((string) ($guestSettings['welcome_message'] ?? ''));
    $extraPolicies = array_filter([
      __('House rules') => trim((string) ($guestSettings['house_rules'] ?? '')),
      __('Children') => trim((string) ($guestSettings['children_policy'] ?? '')),
      __('Pets') => trim((string) ($guestSettings['pets_policy'] ?? '')),
      __('Smoking') => trim((string) ($guestSettings['smoking_policy'] ?? '')),
    ]);
    $youtube = trim((string) ($beSettings['social_youtube'] ?? ''));
    $videoId = null;
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{6,})~', $youtube, $videoMatch)) {
      $videoId = $videoMatch[1];
    }
    $reviews = $reviews ?? collect();
  @endphp

@section('footer_id', 'site-footer')

  <section class="hero-section">
    <div class="container">
      <div class="row">
        <div class="col-lg-6">
          <div class="hero-text">
            <h1>{{ $hotelName }}</h1>
            <p>
              {{ $location !== '' ? $location : __('Reserve your stay') }}
              @if(! empty($beSettings['checkin_time']))
                · {{ __('Check-in') }} {{ $beSettings['checkin_time'] }}
              @endif
            </p>
            <a href="#rooms" class="primary-btn">{{ __('Discover Now') }}</a>
          </div>
        </div>
        <div class="col-xl-4 col-lg-5 offset-xl-2 offset-lg-1">
          <div class="booking-form" id="search">
            <h3>{{ __('Booking Your Hotel') }}</h3>
            <form method="GET" action="{{ route('book.show', $bookingEngine['public_slug']) }}">
              <div class="check-date">
                <label for="checkin">{{ __('Check In:') }}</label>
                <input type="date" id="checkin" name="checkin" value="{{ $checkin }}" required min="{{ now()->format('Y-m-d') }}">
                <i class="icon_calendar"></i>
              </div>
              <div class="check-date">
                <label for="checkout">{{ __('Check Out:') }}</label>
                <input type="date" id="checkout" name="checkout" value="{{ $checkout }}" required min="{{ \Carbon\Carbon::parse($checkin)->addDay()->format('Y-m-d') }}">
                <i class="icon_calendar"></i>
              </div>
              <div class="check-date">
                <label for="guest_count">{{ __('Guests:') }}</label>
                <input id="guest_count" type="number" name="guest_count" min="1" max="50" value="{{ $searchGuestCount }}" required>
              </div>
              <div class="check-date">
                <label for="room_count">{{ __('Room:') }}</label>
                <input id="room_count" type="number" name="room_count" min="1" max="20" value="{{ $searchRoomCount }}" required>
              </div>
              @if($addChildren)
                <div class="check-date">
                  <label for="child_count">{{ __('Children') }}</label>
                  <input id="child_count" type="number" name="child_count" min="0" max="20" value="{{ $searchChildCount }}">
                </div>
              @endif
              <label class="sona-check">
                <input type="checkbox" name="resident" value="1" {{ $isResident ? 'checked' : '' }}>
                <span>{{ __('Tanzania resident') }}</span>
              </label>
              <button type="submit">{{ __('Check Availability') }}</button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class="hero-slider owl-carousel">
      @foreach($slides as $slide)
        <div class="hs-item">
          <img
            class="hs-image"
            src="{{ $slide }}"
            alt="{{ $hotelName }}"
            decoding="async"
            @if($loop->first) fetchpriority="high" @else loading="lazy" @endif
          >
        </div>
      @endforeach
    </div>
  </section>

  <section class="aboutus-section spad" id="about">
    <div class="container">
      <div class="row">
        <div class="col-lg-6">
          <div class="about-text">
            <div class="section-title">
              <span>{{ __('About Us') }}</span>
              <h2>{{ $hotelName }}</h2>
            </div>
            <p class="f-para">
              @if($welcome !== '')
                {{ $welcome }}
              @else
                {{ __('Choose your dates, compare rooms, and confirm a direct booking.') }}
                @if($location !== '')
                  {{ __('We are in :place.', ['place' => $location]) }}
                @endif
              @endif
            </p>
            <p class="s-para">
              {{ $checkinLabel }} → {{ $checkoutLabel }} · {{ $nights }} {{ $nights == 1 ? __('night') : __('nights') }}
            </p>
            @if($services->isNotEmpty())
              <ul class="ap-services sona-checks">
                @foreach($services->take(5) as $service)
                  <li><i class="icon_check"></i> {{ $service['label'] }}</li>
                @endforeach
              </ul>
            @endif
            <a href="#rooms" class="primary-btn about-btn">{{ __('View rooms') }}</a>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="about-pic">
            <div class="row">
              @foreach($aboutPhotos as $photo)
                <div class="col-sm-6">
                  <img src="{{ $photo }}" alt="{{ $hotelName }}">
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  @if($showcase->isNotEmpty())
    <section class="aboutus-page-section">
      <div class="container">
        <div class="about-page-services">
          <div class="row">
            @foreach($showcase->take(3) as $offer)
              @php $tile = $offer['photo_url'] ?: asset('sona/img/about/about-p1.jpg'); @endphp
              <div class="col-md-4">
                <a class="ap-service-item set-bg" href="#room-{{ $offer['room_id'] }}" data-setbg="{{ $tile }}">
                  <div class="api-text"><h3>{{ $offer['name'] }}</h3></div>
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>
  @endif

  @if($services->isNotEmpty())
    <section class="services-section spad" id="services">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="section-title">
              <span>{{ __('What We Do') }}</span>
              <h2>{{ __('Discover Our Services') }}</h2>
            </div>
          </div>
        </div>
        <div class="row">
          @foreach($services as $service)
            <div class="col-lg-4 col-sm-6">
              <div class="service-item">
                <i class="{{ $service['flaticon'] }}"></i>
                <h4>{{ $service['label'] }}</h4>
                <p>{{ __('Included with selected rooms.') }}</p>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  @if($showcase->isNotEmpty())
    <section class="hp-room-section">
      <div class="container-fluid">
        <div class="hp-room-items">
          <div class="row">
            @foreach($showcase as $index => $offer)
              @php
                $photo = $offer['photo_url'] ?: asset('sona/img/room/room-b'.(($index % 4) + 1).'.jpg');
                $fromRate = $offer['rates'][0]['daily_rate'] ?? null;
                $fromCurrency = $offer['rates'][0]['currency'] ?? '';
                $amenityLabels = collect($offer['amenities'] ?? [])->pluck('label')->filter()->take(4)->implode(', ');
              @endphp
              <div class="{{ $showcaseCol }}">
                <div class="hp-room-item set-bg" data-setbg="{{ $photo }}">
                  <div class="hr-text">
                    <h3>{{ $offer['name'] }}</h3>
                    @if($fromRate !== null)
                      <h2>{{ number_format($fromRate, 0) }} {{ $fromCurrency }}<span> / {{ __('night') }}</span></h2>
                    @endif
                    <table>
                      <tbody>
                        <tr>
                          <td class="r-o">{{ __('Capacity:') }}</td>
                          <td>{{ __('Max :count', ['count' => $offer['max_occupancy']]) }}</td>
                        </tr>
                        <tr>
                          <td class="r-o">{{ __('Rooms:') }}</td>
                          <td>{{ $offer['available_rooms'] }}</td>
                        </tr>
                        @if($amenityLabels !== '')
                          <tr>
                            <td class="r-o">{{ __('Services:') }}</td>
                            <td>{{ $amenityLabels }}</td>
                          </tr>
                        @endif
                      </tbody>
                    </table>
                    <a href="#room-{{ $offer['room_id'] }}" class="primary-btn">{{ __('More Details') }}</a>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>
  @endif

  <section class="rooms-section sona-rooms" id="rooms">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="section-title">
            <span>{{ __('Stay with us') }}</span>
            <h2>{{ __('Our Rooms') }}</h2>
            <p class="sona-search-empty" id="sona-search-empty" hidden>{{ __('No rooms match that search.') }}</p>
          </div>
        </div>
      </div>
      <div class="row">
        @if($offers === [])
          <div class="col-lg-12">
            <div class="room-item">
              <div class="ri-text">
                <h4>{{ __('No rooms available') }}</h4>
                <p>{{ __('No rooms available for the selected dates. Please try other dates.') }}</p>
                <a href="#search" class="primary-btn">{{ __('Check Availability') }}</a>
              </div>
            </div>
          </div>
        @endif

        @foreach($offers as $index => $offer)
          @php
            $quoteRooms = min($searchRoomCount, max(1, (int) $offer['max_rooms']));
            $defaultGuests = max(1, min($searchGuestCount, $offer['max_occupancy'] * $quoteRooms));
            $soldOut = (bool) ($offer['sold_out'] ?? false);
            $fromRate = $offer['rates'][0]['daily_rate'] ?? null;
            $fromCurrency = $offer['rates'][0]['currency'] ?? '';
            $photo = $offer['photo_url'] ?: asset('sona/img/room/room-'.(($index % 6) + 1).'.jpg');
            $roomPhotos = collect($offer['photo_urls'] ?? [])->filter()->values();
            if ($roomPhotos->isEmpty()) {
              $roomPhotos = collect([$photo]);
            }
            $amenityLabels = collect($offer['amenities'] ?? [])->pluck('label')->filter()->implode(', ');
            $isErrorForm = (string) old('hotel_room_id') === (string) $offer['room_id'];
          @endphp
          <div class="col-lg-4 col-md-6">
            <article class="room-item" id="room-{{ $offer['room_id'] }}">
              <a class="sona-room-link sona-lightbox" href="{{ $photo }}" title="{{ $offer['name'] }}">
                <img
                  class="sona-room-photo"
                  src="{{ $photo }}"
                  alt="{{ $offer['name'] }}"
                  loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                  decoding="async"
                  onerror="this.onerror=null;this.src=this.src.replace('/storage/','/media/');"
                >
              </a>
              <div class="ri-text">
                @if($roomPhotos->count() > 1)
                  <div class="sona-thumbs">
                    @foreach($roomPhotos->take(4) as $thumbIndex => $thumb)
                      <button type="button" class="js-thumb {{ $thumbIndex === 0 ? 'is-active' : '' }}" data-src="{{ $thumb }}" aria-label="{{ $offer['name'] }}">
                        <img src="{{ $thumb }}" alt="">
                      </button>
                    @endforeach
                  </div>
                @endif
                <h4>{{ $offer['name'] }}</h4>
                @if($fromRate !== null)
                  <h3>{{ number_format($fromRate, 0) }} {{ $fromCurrency }}<span> / {{ __('night') }}</span></h3>
                @endif
                @if(trim((string) $offer['description']) !== '')
                  <p class="sona-clamp">{{ $offer['description'] }}</p>
                @endif
                <table>
                  <tbody>
                    <tr>
                      <td class="r-o">{{ __('Capacity:') }}</td>
                      <td>{{ __('Max :count adults', ['count' => $offer['max_occupancy']]) }}</td>
                    </tr>
                    <tr>
                      <td class="r-o">{{ __('Rooms:') }}</td>
                      <td>{{ trans_choice(':count room left|:count rooms left', $offer['available_rooms'], ['count' => $offer['available_rooms']]) }}</td>
                    </tr>
                    @if($amenityLabels !== '')
                      <tr>
                        <td class="r-o">{{ __('Services:') }}</td>
                        <td>{{ $amenityLabels }}</td>
                      </tr>
                    @endif
                  </tbody>
                </table>

                @foreach($offer['rates'] as $rateIndex => $rate)
                  @php
                    $quoteTotal = round($rate['daily_rate'] * $nights * $quoteRooms, 0);
                  @endphp
                  <div class="sona-rate {{ $rateIndex === 0 ? 'is-selected' : '' }}" data-rate-card>
                    <div>
                      <strong>{{ number_format($rate['daily_rate'], 0) }} {{ $rate['currency'] }}</strong>
                      <span>{{ $rate['name'] }} · {{ $rate['meal_plan_label'] }}</span>
                      <span>{{ __(':total :currency for :rooms rooms, :nights nights', ['total' => number_format($quoteTotal, 0), 'currency' => $rate['currency'], 'rooms' => $quoteRooms, 'nights' => $nights]) }}</span>
                      @if($rate['policy'])
                        <span>{{ $rate['policy'] }}</span>
                      @endif
                    </div>
                    @if($soldOut)
                      <div class="sona-sold">{{ __('Sold out') }}</div>
                    @else
                      <button type="button" class="primary-btn js-book-rate"
                        data-form="book-form-{{ $index }}"
                        data-rate-id="{{ $rate['rate_plan_id'] }}">
                        {{ __('Book this rate') }}
                      </button>
                    @endif
                  </div>
                @endforeach

              </div>
            </article>
          </div>
          @unless($soldOut)
            <div class="col-12">
              <div class="sona-reserve {{ $isErrorForm ? 'is-open' : '' }}" id="book-panel-{{ $index }}">
                <div class="row">
                  <div class="col-lg-7">
                    <div class="room-details-item">
                      <img src="{{ $photo }}" alt="{{ $offer['name'] }}">
                      <div class="rd-text">
                        <div class="rd-title">
                          <h3>{{ $offer['name'] }}</h3>
                        </div>
                        @if($fromRate !== null)
                          <h2>{{ number_format($fromRate, 0) }} {{ $fromCurrency }}<span> / {{ __('night') }}</span></h2>
                        @endif
                        <p class="sona-picked" data-picked>
                          {{ $offer['rates'][0]['name'] ?? '' }}
                          @if(! empty($offer['rates'][0]['meal_plan_label']))
                            · {{ $offer['rates'][0]['meal_plan_label'] }}
                          @endif
                        </p>
                        @if(trim((string) $offer['description']) !== '')
                          <p>{{ $offer['description'] }}</p>
                        @endif
                      </div>
                    </div>
                  </div>
                  <div class="col-lg-5">
                    <div class="room-booking">
                      <h3>{{ __('Your Reservation') }}</h3>
                      <form id="book-form-{{ $index }}" method="POST" action="{{ route('book.store', $bookingEngine['public_slug']) }}">
                      @csrf
                      <input type="hidden" name="checkin" value="{{ $checkin }}">
                      <input type="hidden" name="checkout" value="{{ $checkout }}">
                      <input type="hidden" name="hotel_room_id" value="{{ $offer['room_id'] }}">
                      <input type="hidden" name="hotel_rate_plan_id" value="{{ $isErrorForm ? old('hotel_rate_plan_id', $offer['rate_plan_id']) : $offer['rate_plan_id'] }}" data-rate-plan-input>
                      <input type="hidden" name="guest_type" value="{{ $guestType }}">

                      <div class="check-date">
                        <label for="room_count_{{ $index }}">{{ __('Rooms') }} *</label>
                        <input id="room_count_{{ $index }}" type="number" name="room_count" min="1" max="{{ $offer['max_rooms'] }}" value="{{ $isErrorForm ? old('room_count', $quoteRooms) : $quoteRooms }}" required>
                        @error('room_count')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      <div class="check-date">
                        <label for="guest_count_{{ $index }}">{{ __('Adults') }} *</label>
                        <input id="guest_count_{{ $index }}" type="number" name="guest_count" min="1" max="{{ $offer['max_occupancy'] * $offer['max_rooms'] }}" value="{{ $isErrorForm ? old('guest_count', $defaultGuests) : $defaultGuests }}" required>
                        @error('guest_count')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      @if($addChildren)
                        <div class="check-date">
                          <label for="child_count_{{ $index }}">{{ __('Children') }}</label>
                          <input id="child_count_{{ $index }}" type="number" name="child_count" min="0" max="20" value="{{ $isErrorForm ? old('child_count', $searchChildCount) : $searchChildCount }}">
                          @error('child_count')<span class="sona-error">{{ $message }}</span>@enderror
                        </div>
                      @endif
                      <div class="check-date">
                        <label for="guest_name_{{ $index }}">{{ __('Guest name') }} *</label>
                        <input id="guest_name_{{ $index }}" type="text" name="guest_name" maxlength="160" required value="{{ $isErrorForm ? old('guest_name') : '' }}">
                        @error('guest_name')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      <div class="check-date">
                        <label for="guest_email_{{ $index }}">{{ __('Email') }}</label>
                        <input id="guest_email_{{ $index }}" type="email" name="guest_email" value="{{ $isErrorForm ? old('guest_email') : '' }}">
                        @error('guest_email')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      <div class="check-date">
                        <label for="guest_phone_{{ $index }}">{{ __('Phone') }}</label>
                        <input id="guest_phone_{{ $index }}" type="text" name="guest_phone" value="{{ $isErrorForm ? old('guest_phone') : '' }}">
                        @error('guest_phone')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      <div class="check-date">
                        <label for="coupon_code_{{ $index }}">{{ __('Promo code') }}</label>
                        <div class="sona-promo">
                          <input id="coupon_code_{{ $index }}" type="text" name="coupon_code" value="{{ $isErrorForm ? old('coupon_code') : '' }}" style="text-transform:uppercase" data-coupon-input>
                          <button type="button" class="sona-inline-btn js-apply-coupon" data-form="book-form-{{ $index }}">{{ __('Apply') }}</button>
                        </div>
                        <span class="sona-promo-msg" data-coupon-msg hidden></span>
                        @error('coupon_code')<span class="sona-error">{{ $message }}</span>@enderror
                      </div>
                      @if(! empty($depositPolicy['required']))
                        <label class="sona-check">
                          <input type="checkbox" name="deposit_acknowledged" value="1" {{ $isErrorForm && old('deposit_acknowledged') ? 'checked' : '' }} required>
                          <span>{{ __('I understand a :percent% deposit is required on confirmation and will be applied as prepaid toward my stay.', ['percent' => $depositPolicy['percent']]) }}</span>
                        </label>
                        @error('deposit_acknowledged')<span class="sona-error">{{ $message }}</span>@enderror
                      @endif
                      @if($showTimes)
                        <div class="check-date">
                          <label for="arrival_time_{{ $index }}">{{ __('Arrival time') }}</label>
                          <input id="arrival_time_{{ $index }}" type="text" name="arrival_time" placeholder="{{ __('e.g. 2:00 PM') }}" value="{{ $isErrorForm ? old('arrival_time') : '' }}">
                        </div>
                        <div class="check-date">
                          <label for="departure_time_{{ $index }}">{{ __('Departure time') }}</label>
                          <input id="departure_time_{{ $index }}" type="text" name="departure_time" placeholder="{{ __('e.g. 10:00 AM') }}" value="{{ $isErrorForm ? old('departure_time') : '' }}">
                        </div>
                      @endif
                      <div class="check-date">
                        <label for="special_request_{{ $index }}">{{ __('Special request') }}</label>
                        <textarea id="special_request_{{ $index }}" name="special_request">{{ $isErrorForm ? old('special_request') : '' }}</textarea>
                      </div>
                      <button type="submit">{{ __('Confirm booking') }}</button>
                    </form>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          @endunless
        @endforeach
      </div>
    </div>
  </section>

  @if($reviews->isNotEmpty())
    <section class="testimonial-section spad" id="reviews">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="section-title">
              <span>{{ __('Testimonials') }}</span>
              <h2>{{ __('What Customers Say?') }}</h2>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-lg-8 offset-lg-2">
            <div class="{{ $reviews->count() > 1 ? 'testimonial-slider owl-carousel' : '' }}">
              @foreach($reviews as $review)
                @php
                  $score = (float) $review->rating;
                  $guest = trim((string) $review->guest_name) !== '' ? $review->guest_name : __('Guest');
                @endphp
                <div class="ts-item">
                  @if(trim((string) $review->title) !== '')
                    <h5>{{ $review->title }}</h5>
                  @endif
                  <p>{{ $review->body }}</p>
                  <div class="ti-author">
                    <div class="rating" aria-label="{{ $score }}">
                      @for($star = 1; $star <= 5; $star++)
                        @if($score >= $star)
                          <i class="icon_star"></i>
                        @elseif($score >= $star - 0.5)
                          <i class="icon_star-half_alt"></i>
                        @else
                          <i class="icon_star sona-star-empty"></i>
                        @endif
                      @endfor
                    </div>
                    <h5> - {{ $guest }}</h5>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </section>
  @endif

  @if($videoId)
    <section class="video-section set-bg" data-setbg="{{ $slides->first() }}">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="video-text">
              <h2>{{ __('Discover Our Hotel & Services.') }}</h2>
              <p>{{ $location !== '' ? $location : $hotelName }}</p>
              <a href="https://www.youtube.com/watch?v={{ $videoId }}" class="play-btn video-popup">
                <img src="{{ asset('sona/img/play.png') }}" alt="{{ __('Play video') }}">
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  @endif

  @if($gallery->count() >= 2)
    <section class="gallery-section spad" id="gallery">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="section-title">
              <span>{{ __('Our Gallery') }}</span>
              <h2>{{ __('Discover Our Rooms') }}</h2>
            </div>
          </div>
        </div>
        <div class="row">
          @if($gallery->count() >= 4)
            <div class="col-lg-6">
              <a class="gallery-item set-bg sona-lightbox" href="{{ $gallery[0]['url'] }}" data-setbg="{{ $gallery[0]['url'] }}" title="{{ $gallery[0]['name'] }}">
                <div class="gi-text"><h3>{{ $gallery[0]['name'] }}</h3></div>
              </a>
              <div class="row">
                <div class="col-sm-6">
                  <a class="gallery-item set-bg sona-lightbox" href="{{ $gallery[2]['url'] }}" data-setbg="{{ $gallery[2]['url'] }}" title="{{ $gallery[2]['name'] }}">
                    <div class="gi-text"><h3>{{ $gallery[2]['name'] }}</h3></div>
                  </a>
                </div>
                <div class="col-sm-6">
                  <a class="gallery-item set-bg sona-lightbox" href="{{ $gallery[3]['url'] }}" data-setbg="{{ $gallery[3]['url'] }}" title="{{ $gallery[3]['name'] }}">
                    <div class="gi-text"><h3>{{ $gallery[3]['name'] }}</h3></div>
                  </a>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <a class="gallery-item large-item set-bg sona-lightbox" href="{{ $gallery[1]['url'] }}" data-setbg="{{ $gallery[1]['url'] }}" title="{{ $gallery[1]['name'] }}">
                <div class="gi-text"><h3>{{ $gallery[1]['name'] }}</h3></div>
              </a>
            </div>
          @else
            @foreach($gallery as $shot)
              <div class="col-lg-6 col-md-6">
                <a class="gallery-item set-bg sona-lightbox" href="{{ $shot['url'] }}" data-setbg="{{ $shot['url'] }}" title="{{ $shot['name'] }}">
                  <div class="gi-text"><h3>{{ $shot['name'] }}</h3></div>
                </a>
              </div>
            @endforeach
          @endif
        </div>
        @if($gallery->count() > 4)
          <div class="row">
            @foreach($gallery->slice(4) as $shot)
              <div class="col-lg-3 col-sm-6">
                <a class="gallery-item set-bg sona-lightbox" href="{{ $shot['url'] }}" data-setbg="{{ $shot['url'] }}" title="{{ $shot['name'] }}">
                  <div class="gi-text"><h3>{{ $shot['name'] }}</h3></div>
                </a>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>
  @endif

  <section class="contact-section spad" id="contact">
    <div class="container">
      <div class="row">
        <div class="col-lg-4">
          <div class="contact-text">
            <h2>{{ __('Contact Info') }}</h2>
            <p>{{ __('Call, email, or book a room directly with :hotel.', ['hotel' => $hotelName]) }}</p>
            <table>
              <tbody>
                @if($addressLine !== '')
                  <tr>
                    <td class="c-o">{{ __('Address:') }}</td>
                    <td>{{ $addressLine }}</td>
                  </tr>
                @endif
                @if($displayPhone !== '')
                  <tr>
                    <td class="c-o">{{ __('Phone:') }}</td>
                    <td><a href="tel:{{ $telPhone }}">{{ $displayPhone }}</a></td>
                  </tr>
                @endif
                @if($hotel->email)
                  <tr>
                    <td class="c-o">{{ __('Email:') }}</td>
                    <td><a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></td>
                  </tr>
                @endif
                <tr>
                  <td class="c-o">{{ __('Check-in:') }}</td>
                  <td>{{ $beSettings['checkin_time'] ?? '1PM' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="col-lg-7 offset-lg-1">
          <div class="contact-text">
            <h2>{{ __('Plan your stay') }}</h2>
            <p>{{ $checkinLabel }} → {{ $checkoutLabel }} · {{ $nights }} {{ $nights == 1 ? __('night') : __('nights') }}</p>
            <a href="#search" class="primary-btn">{{ __('Check Availability') }}</a>
          </div>
        </div>
      </div>
      @if($mapSrc)
        <div class="map">
          <iframe src="{{ $mapSrc }}" height="470" style="border:0;" allowfullscreen="" loading="lazy" title="{{ $hotelName }}"></iframe>
        </div>
      @endif
    </div>
  </section>

  <section class="services-section spad" id="policies">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="section-title">
            <span>{{ __('Before you arrive') }}</span>
            <h2>{{ __('Stay policies') }}</h2>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-4 col-sm-6">
          <div class="service-item">
            <i class="flaticon-044-clock-1"></i>
            <h4>{{ __('Check-in & check-out') }}</h4>
            <p>{{ __('Check-in :in. Check-out :out.', ['in' => $beSettings['checkin_time'] ?? '1PM', 'out' => $beSettings['checkout_time'] ?? '11AM']) }}</p>
          </div>
        </div>
        <div class="col-lg-4 col-sm-6">
          <div class="service-item">
            <i class="flaticon-024-towel"></i>
            <h4>{{ __('Early / late') }}</h4>
            <p>{{ $beSettings['early_checkin_policy'] ?? __('Early check-in and late check-out may be charged extra.') }}</p>
          </div>
        </div>
        <div class="col-lg-4 col-sm-6">
          <div class="service-item">
            <i class="flaticon-026-bed"></i>
            <h4>{{ __('Cancellation') }}</h4>
            <p>{{ $beSettings['cancellation_policy'] ?? __('Please contact the hotel for cancellation terms.') }}</p>
          </div>
        </div>
        @foreach($extraPolicies as $policyTitle => $policyText)
          <div class="col-lg-4 col-sm-6">
            <div class="service-item">
              <i class="flaticon-015-door-hanger"></i>
              <h4>{{ $policyTitle }}</h4>
              <p>{{ $policyText }}</p>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    jQuery(function ($) {
      var previewUrl = @json(route('book.coupon-preview', $bookingEngine['public_slug']));
      var csrf = @json(csrf_token());

      $('#checkin').on('change', function () {
        var next = this.value;
        if (!next) return;
        var minOut = new Date(next + 'T00:00:00');
        minOut.setDate(minOut.getDate() + 1);
        var iso = minOut.toISOString().slice(0, 10);
        $('#checkout').attr('min', iso);
        if ($('#checkout').val() && $('#checkout').val() <= next) {
          $('#checkout').val(iso);
        }
      });

      $('.js-book-rate').on('click', function () {
        var $btn = $(this);
        var $form = $('#' + $btn.data('form'));
        var $panel = $form.closest('.sona-reserve');
        $('.sona-reserve').not($panel).removeClass('is-open');
        $panel.addClass('is-open');
        $form.find('[data-rate-plan-input]').val($btn.data('rate-id'));
        var $card = $btn.closest('[data-rate-card]');
        $card.closest('.room-item').find('[data-rate-card]').removeClass('is-selected');
        $card.addClass('is-selected');
        var picked = $.trim($card.find('strong').text() + ' ' + $card.find('span').first().text());
        if (picked) $panel.find('[data-picked]').text(picked);
        $('html, body').animate({ scrollTop: $panel.offset().top - 80 }, 220);
      });

      var $open = $('.sona-reserve.is-open').first();
      if ($open.length) {
        $('html, body').scrollTop($open.offset().top - 80);
      }

      function setPromoMsg($form, ok, text) {
        var $msg = $form.find('[data-coupon-msg]');
        $msg.removeAttr('hidden').toggleClass('is-ok', !!ok).toggleClass('is-err', !ok).text(text || '');
      }

      function filterRooms(term) {
        term = String(term || '').trim().toLowerCase();
        var visible = 0;
        $('.room-item, .hp-room-item').each(function () {
          var match = term === '' || $(this).text().toLowerCase().indexOf(term) !== -1;
          $(this).parent().toggle(match);
          if (match && $(this).hasClass('room-item')) visible++;
        });
        $('#sona-search-empty').prop('hidden', term === '' || visible > 0);
      }

      $('#sona-room-search').on('submit', function (event) {
        event.preventDefault();
        filterRooms($('#search-input').val());
        $('.search-model').fadeOut(200);
        var $first = $('.room-item').not('.is-filtered-out').first();
        if ($first.length) {
          $('html, body').animate({ scrollTop: $first.offset().top - 80 }, 220);
        }
      });

      $('#search-input').on('input', function () {
        filterRooms(this.value);
      });

      var initialQuery = new URLSearchParams(window.location.search).get('q');
      if (initialQuery) {
        $('#search-input').val(initialQuery);
        filterRooms(initialQuery);
      }

      $('.js-thumb').on('click', function () {
        var src = $(this).data('src');
        var $room = $(this).closest('.room-item');
        $room.find('.sona-room-photo').attr('src', src);
        $room.find('.sona-room-link').attr('href', src);
        $(this).addClass('is-active').siblings().removeClass('is-active');
      });

      if ($.fn.magnificPopup) {
        $('.sona-lightbox').magnificPopup({
          type: 'image',
          gallery: { enabled: true },
          mainClass: 'mfp-fade',
          removalDelay: 200
        });
      }

      $('.js-apply-coupon').on('click', function () {
        var $form = $('#' + $(this).data('form'));
        var code = String($form.find('[data-coupon-input]').val() || '').trim();
        if (!code) {
          setPromoMsg($form, false, @json(__('Enter a promo code.')));
          return;
        }

        setPromoMsg($form, true, @json(__('Checking…')));

        $.ajax({
          url: previewUrl,
          method: 'POST',
          dataType: 'json',
          headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          data: {
            coupon_code: code,
            checkin: $form.find('[name="checkin"]').val(),
            checkout: $form.find('[name="checkout"]').val(),
            hotel_room_id: $form.find('[name="hotel_room_id"]').val(),
            hotel_rate_plan_id: $form.find('[data-rate-plan-input]').val(),
            room_count: $form.find('[name="room_count"]').val() || 1,
            guest_type: $form.find('[name="guest_type"]').val() || 'international'
          }
        }).done(function (res) {
          if (!res || !res.valid) {
            setPromoMsg($form, false, (res && res.message) || @json(__('This promo code is not valid.')));
            return;
          }
          var currency = res.currency || '';
          var text = res.message + ' −' + Number(res.discount_amount || 0).toLocaleString() + ' ' + currency
            + ' → ' + Number(res.total || 0).toLocaleString() + ' ' + currency;
          setPromoMsg($form, true, text);
        }).fail(function (xhr) {
          var msg = @json(__('Could not check this promo code.'));
          if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
          if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.coupon_code) {
            msg = xhr.responseJSON.errors.coupon_code[0];
          }
          setPromoMsg($form, false, msg);
        });
      });
    });
  </script>
@endpush
