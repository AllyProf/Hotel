@php
  $hotelName = $hotel->display_name ?: $hotel->name;
@endphp
<p>{{ __('Hello:name,', ['name' => $order->vendor?->contact_person ? ' '.$order->vendor->contact_person : '']) }}</p>
<p>{{ __('Please find invoice details for purchase order :po from :hotel.', ['po' => $order->po_number, 'hotel' => $hotelName]) }}</p>
<ul>
  <li><strong>{{ __('Invoice #:') }}</strong> {{ $order->invoice_number ?? '—' }}</li>
  <li><strong>{{ __('Invoice date:') }}</strong> {{ $order->invoiced_at?->format('d M Y') ?? '—' }}</li>
  <li><strong>{{ __('Total:') }}</strong> {{ number_format((float) $order->total, 2) }}</li>
</ul>
<p>{{ __('Thank you.') }}</p>