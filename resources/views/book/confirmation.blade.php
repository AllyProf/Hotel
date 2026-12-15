@extends('layouts.booking-public')

@section('title', __('Booking confirmed'))

@section('header_class', 'header-section header-normal')

@section('content')
  @php
    $rooms = $reservation->rooms[0]['numberOfRooms'] ?? 1;
    $adults = $reservation->rooms[0]['occupancy']['adults'] ?? '—';
    $engine = is_array($reservation->payload['booking_engine'] ?? null) ? $reservation->payload['booking_engine'] : [];
    $publicSlug = $bookingEngine['public_slug'] ?? '';
  @endphp

  <div class="breadcrumb-section">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="breadcrumb-text">
            <h2>{{ __('Booking confirmed') }}</h2>
            <div class="bt-option">
              <a href="{{ route('book.show', $publicSlug) }}">{{ __('Home') }}</a>
              <span>{{ __('Reservation') }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section class="rooms-section spad">
    <div class="container">
      <div class="row">
        <div class="col-lg-8 offset-lg-2">
          <div class="room-item">
            <div class="ri-text">
              <h4>{{ __('Thank you, :name', ['name' => $reservation->guestName()]) }}</h4>
              <p>
                {{ __('Your stay at :hotel is confirmed. Reference :ref.', ['hotel' => $hotel->display_name ?: $hotel->name, 'ref' => $reservation->booking_id]) }}
              </p>
              <table>
                <tbody>
                  <tr>
                    <td class="r-o">{{ __('Guest') }}</td>
                    <td>{{ $reservation->guestName() }}</td>
                  </tr>
                  <tr>
                    <td class="r-o">{{ __('Check-in') }}</td>
                    <td>
                      {{ $reservation->checkin?->format('D, d M Y') }}
                      @if(! empty($engine['arrival_time'] ?? $beSettings['checkin_time']))
                        · {{ $engine['arrival_time'] ?? $beSettings['checkin_time'] }}
                      @endif
                    </td>
                  </tr>
                  <tr>
                    <td class="r-o">{{ __('Check-out') }}</td>
                    <td>
                      {{ $reservation->checkout?->format('D, d M Y') }}
                      @if(! empty($engine['departure_time'] ?? $beSettings['checkout_time']))
                        · {{ $engine['departure_time'] ?? $beSettings['checkout_time'] }}
                      @endif
                    </td>
                  </tr>
                  <tr>
                    <td class="r-o">{{ __('Room type') }}</td>
                    <td>{{ $reservation->roomLabel() !== '—' ? $reservation->roomLabel() : '—' }}</td>
                  </tr>
                  <tr>
                    <td class="r-o">{{ __('Rooms') }}</td>
                    <td>
                      {{ $rooms }} {{ $rooms == 1 ? __('room') : __('rooms') }},
                      {{ $adults }} {{ (int) $adults === 1 ? __('adult') : __('adults') }}
                      @if(! empty($engine['child_count']))
                        , {{ $engine['child_count'] }} {{ (int) $engine['child_count'] === 1 ? __('child') : __('children') }}
                      @endif
                    </td>
                  </tr>
                  @if(! empty($engine['coupon_code']))
                    <tr>
                      <td class="r-o">{{ __('Promo') }}</td>
                      <td>
                        {{ $engine['coupon_code'] }}
                        @if(isset($engine['coupon_discount_amount']))
                          · −{{ number_format((float) $engine['coupon_discount_amount'], 2) }} {{ $reservation->currency }}
                        @endif
                      </td>
                    </tr>
                  @endif
                  @if(! empty($engine['subtotal_before_coupon']))
                    <tr>
                      <td class="r-o">{{ __('Subtotal') }}</td>
                      <td>{{ number_format((float) $engine['subtotal_before_coupon'], 2) }} {{ $reservation->currency }}</td>
                    </tr>
                  @endif
                  @if(! empty($engine['deposit_amount']))
                    <tr>
                      <td class="r-o">{{ __('Deposit paid') }}</td>
                      <td>
                        {{ number_format((float) $engine['deposit_amount'], 2) }} {{ $reservation->currency }}
                        @if(! empty($engine['deposit_percent']))
                          ({{ $engine['deposit_percent'] }}%)
                        @endif
                      </td>
                    </tr>
                  @endif
                  <tr>
                    <td class="r-o">{{ __('Total') }}</td>
                    <td><strong>{{ number_format((float) $reservation->amount_after_tax, 2) }} {{ $reservation->currency }}</strong></td>
                  </tr>
                </tbody>
              </table>

              @if(! empty($beSettings['cancellation_policy']))
                <h4>{{ __('Cancellation') }}</h4>
                <p>{{ $beSettings['cancellation_policy'] }}</p>
              @endif

              <div class="sona-confirm-actions">
                <a href="{{ route('book.show', $publicSlug) }}" class="primary-btn">{{ __('Book another stay') }}</a>
                <button type="button" class="primary-btn sona-no-print" onclick="window.print()">{{ __('Print confirmation') }}</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection
