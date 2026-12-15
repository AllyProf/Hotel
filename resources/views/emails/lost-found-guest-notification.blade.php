@php
  $hotelName = $hotel->display_name ?: $hotel->name;
  $guestName = $reservation->guestName();
  $roomLabel = $item->room_no ? __('Room :room', ['room' => $item->room_no]) : ($reservation->assignedRoomLabel() !== '—' ? $reservation->assignedRoomLabel() : __('our property'));
  $contactEmail = $frontDeskEmail !== '' ? $frontDeskEmail : ($hotel->email ?? '');
  $contactPhone = trim((string) ($frontDeskPhone ?? $hotel->phone ?? ''));
  $mailto = $contactEmail !== '' ? 'mailto:'.$contactEmail.'?subject='.rawurlencode(__('Lost property inquiry · :ref', ['ref' => $item->reference_no])) : null;
  $tel = $contactPhone !== '' ? 'tel:'.preg_replace('/\s+/', '', $contactPhone) : null;
@endphp

<p>{{ __('Dear :name,', ['name' => $guestName]) }}</p>

<p>
  {!! __('We are reaching out from <strong>:hotel</strong> because an item was found that may belong to you following your recent stay', ['hotel' => e($hotelName)]) !!}{{ $item->room_no ? ' '.__('in :room.', ['room' => $roomLabel]) : '.' }}
</p>

<table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;font-size:14px;max-width:520px;">
  <tr><th align="left">{{ __('Reference') }}</th><td>{{ $item->reference_no }}</td></tr>
  <tr><th align="left">{{ __('Item') }}</th><td>{{ $item->item_name }}</td></tr>
  <tr><th align="left">{{ __('Category') }}</th><td>{{ $item->categoryLabel() }}</td></tr>
  @if($item->logged_at)
    <tr><th align="left">{{ __('Logged') }}</th><td>{{ $item->logged_at->format('d M Y') }}</td></tr>
  @endif
  <tr><th align="left">{{ __('Booking') }}</th><td>{{ $reservation->booking_id }}</td></tr>
</table>

<p>{{ __('If this might be yours, please contact our front desk so we can verify ownership and arrange collection. You may be asked for a brief description or ID.') }}</p>

@if($mailto || $tel)
  <p style="margin:24px 0;">
    @if($mailto)
      <a href="{{ $mailto }}"
        style="display:inline-block;padding:12px 20px;background:#940000;color:#fff;text-decoration:none;font-weight:600;border-radius:4px;margin-right:8px;">
        {{ __('Reply to front desk') }}
      </a>
    @endif
    @if($tel)
      <a href="{{ $tel }}"
        style="display:inline-block;padding:12px 20px;background:#333;color:#fff;text-decoration:none;font-weight:600;border-radius:4px;">
        {{ __('Call :phone', ['phone' => $contactPhone]) }}
      </a>
    @endif
  </p>
@endif

<p style="font-size:13px;color:#666;">
  {{ __('If this item is not yours, please ignore this message. We will keep unclaimed items for a limited time per hotel policy.') }}
</p>

<p>{{ __('Thank you,') }}<br>{{ $hotelName }}</p>