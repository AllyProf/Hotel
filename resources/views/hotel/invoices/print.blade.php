<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Invoice {{ $invoice->invoice_number }}</title>
  <style>
    body { font-family: "Century Gothic", CenturyGothic, AppleGothic, "Segoe UI", Tahoma, sans-serif; color: #111; margin: 32px; }
    h1 { margin: 0 0 4px; font-size: 22px; color: #940000; }
    .muted { color: #666; }
    .row { display: flex; justify-content: space-between; gap: 24px; margin: 24px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; font-size: 13px; }
    th { background: #f7f3ee; }
    .right { text-align: right; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .badge-paid { background: #e8f6ec; color: #146c2e; }
    .badge-due { background: #fff7e6; color: #b45309; }
    .badge-overdue { background: #fdecec; color: #940000; }
    .badge-cancelled { background: #eee; color: #555; }
    @media print { .no-print { display: none !important; } body { margin: 12px; } }
  </style>
</head>
<body>
  <div class="no-print" style="margin-bottom:16px">
    <button onclick="window.print()">{{ __('Print') }}</button>
    <a href="{{ route('hotel.invoices.show', $invoice) }}">{{ __('Back') }}</a>
  </div>

  <h1>{{ config('app.name', 'Hotel SaaS') }}</h1>
  <p class="muted">{{ __('Subscription invoice') }}</p>

  <div class="row">
    <div>
      <strong>{{ __('Billed to') }}</strong><br>
      {{ $hotel->display_name ?: $hotel->name }}<br>
      @if($hotel->address) {{ $hotel->address }}<br> @endif
      {{ collect([$hotel->city, $hotel->country])->filter()->implode(', ') }}
    </div>
    <div class="right">
      <strong>{{ $invoice->invoice_number }}</strong><br>
      Date: {{ $invoice->invoice_date?->format('d M Y') }}<br>
      Period: {{ $invoice->periodLabel() }}<br>
      <span class="badge badge-{{ $invoice->status }}">{{ $invoice->statusLabel() }}</span>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>{{ __('Description') }}</th>
        <th class="right">{{ __('Qty') }}</th>
        <th class="right">{{ __('Unit') }}</th>
        <th class="right">{{ __('Total') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($invoice->line_items ?? [] as $line)
        <tr>
          <td>{{ $line['label'] ?? $invoice->description }}</td>
          <td class="right">{{ $line['qty'] ?? 1 }}</td>
          <td class="right">{{ number_format((float) ($line['unit_price'] ?? 0), 2) }}</td>
          <td class="right">{{ number_format((float) ($line['total'] ?? 0), 2) }}</td>
        </tr>
      @empty
        <tr>
          <td>{{ $invoice->description }}</td>
          <td class="right">1</td>
          <td class="right">{{ number_format((float) $invoice->amount, 2) }}</td>
          <td class="right">{{ number_format((float) $invoice->amount, 2) }}</td>
        </tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <th colspan="3" class="right">{{ __('Total') }}</th>
        <th class="right">{{ $invoice->amountLabel() }}</th>
      </tr>
    </tfoot>
  </table>

  @if($invoice->paid_at)
    <p class="muted">Paid on {{ $invoice->paid_at->format('d M Y') }}@if($invoice->payment_method) via {{ $invoice->payment_method }}@endif.</p>
  @endif
</body>
</html>
