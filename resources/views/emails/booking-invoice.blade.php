@php
  $payload = is_array($reservation->payload) ? $reservation->payload : [];
  $guest = is_array($payload['guest'] ?? null) ? $payload['guest'] : [];
  $hotelName = $hotel->display_name ?: $hotel->name;
@endphp

<p>{{ __('Dear :name,', ['name' => $reservation->guestName()]) }}</p>

<p>{!! __('Please find your booking invoice details below for <strong>:hotel</strong>.', ['hotel' => e($hotelName)]) !!}</p>

<table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;font-size:14px;">
  <tr><th align="left">{{ __('Booking ID') }}</th><td>{{ $reservation->booking_id }}</td></tr>
  <tr><th align="left">{{ __('Guest') }}</th><td>{{ $reservation->guestName() }}</td></tr>
  <tr><th align="left">{{ __('Check-in') }}</th><td>{{ $reservation->checkinLabel() }}</td></tr>
  <tr><th align="left">{{ __('Check-out') }}</th><td>{{ $reservation->checkoutLabel() }}</td></tr>
  <tr><th align="left">{{ __('Room') }}</th><td>{{ $reservation->roomLabel() }}</td></tr>
  <tr><th align="left">{{ __('Rooms') }}</th><td>{{ $reservation->roomCount() ?: '—' }}</td></tr>
  <tr><th align="left">{{ __('Guests') }}</th><td>{{ $reservation->guestCount() ?: '—' }}</td></tr>
  <tr><th align="left">{{ __('Total') }}</th><td>{{ $reservation->priceLabel() }}</td></tr>
  <tr><th align="left">{{ __('Amount paid') }}</th><td>{{ number_format($reservation->effectiveAmountPaid(), 2) }} {{ $reservation->currency }}</td></tr>
  <tr><th align="left">{{ __('Balance due') }}</th><td>{{ $reservation->balanceLabel() }}</td></tr>
  @if(!empty($payload['bill_to']))
    <tr><th align="left">{{ __('Bill to') }}</th><td>{{ $payload['bill_to'] }}</td></tr>
  @endif
  @if(!empty($guest['email']))
    <tr><th align="left">{{ __('Guest email') }}</th><td>{{ $guest['email'] }}</td></tr>
  @endif
</table>

<p>{{ __('Thank you for choosing :hotel.', ['hotel' => $hotelName]) }}</p>