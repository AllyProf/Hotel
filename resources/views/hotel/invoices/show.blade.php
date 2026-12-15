@extends('layouts.app')

@section('title', __('Invoice').' '.$invoice->invoice_number)

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-file-text-o"></i> {{ __('Invoice') }} {{ $invoice->invoice_number }}</h1>
      <p>{{ $invoice->description }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.invoices.index') }}">{{ __('Invoices') }}</a></li>
      <li class="breadcrumb-item">{{ $invoice->invoice_number }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-lg-8 mb-4">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title">{{ __('Invoice details') }}</h3>
          <div>
            <a href="{{ route('hotel.invoices.print', $invoice) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
              <i class="fa fa-print"></i> {{ __('Print') }}
            </a>
            <a href="{{ route('hotel.invoices.index') }}" class="btn btn-secondary btn-sm">{{ __('Back') }}</a>
          </div>
        </div>
        <div class="tile-body">
          <div class="row mb-4">
            <div class="col-md-6">
              <p class="text-muted mb-1">{{ __('Billed to') }}</p>
              <strong>{{ $hotel->display_name ?: $hotel->name }}</strong><br>
              @if($hotel->address) {{ $hotel->address }}<br> @endif
              {{ collect([$hotel->city, $hotel->country])->filter()->implode(', ') }}<br>
              @if($hotel->email) {{ $hotel->email }} @endif
            </div>
            <div class="col-md-6 text-md-right">
              <p class="mb-1"><span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></p>
              <p class="mb-1"><strong>{{ __('Invoice date:') }}</strong> {{ $invoice->invoice_date?->format('d M Y') }}</p>
              <p class="mb-1"><strong>{{ __('Period:') }}</strong> {{ $invoice->periodLabel() }}</p>
              @if($invoice->paid_at)
                <p class="mb-0"><strong>{{ __('Paid on:') }}</strong> {{ $invoice->paid_at->format('d M Y') }}
                  @if($invoice->payment_method) ({{ $invoice->payment_method }}) @endif
                </p>
              @endif
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>{{ __('Description') }}</th>
                  <th class="text-right">{{ __('Qty') }}</th>
                  <th class="text-right">{{ __('Unit') }}</th>
                  <th class="text-right">{{ __('Total') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($invoice->line_items ?? [] as $line)
                  <tr>
                    <td>{{ $line['label'] ?? $invoice->description }}</td>
                    <td class="text-right">{{ $line['qty'] ?? 1 }}</td>
                    <td class="text-right">{{ number_format((float) ($line['unit_price'] ?? 0), 2) }}</td>
                    <td class="text-right">{{ number_format((float) ($line['total'] ?? 0), 2) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td>{{ $invoice->description }}</td>
                    <td class="text-right">1</td>
                    <td class="text-right">{{ number_format((float) $invoice->amount, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $invoice->amount, 2) }}</td>
                  </tr>
                @endforelse
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="3" class="text-right">{{ __('Subtotal') }}</th>
                  <th class="text-right">{{ number_format((float) $invoice->amount, 2) }} {{ $invoice->currency }}</th>
                </tr>
                <tr>
                  <th colspan="3" class="text-right">{{ __('Tax') }}</th>
                  <th class="text-right">{{ number_format((float) $invoice->tax, 2) }} {{ $invoice->currency }}</th>
                </tr>
                <tr>
                  <th colspan="3" class="text-right">{{ __('Total') }}</th>
                  <th class="text-right">{{ $invoice->amountLabel() }}</th>
                </tr>
              </tfoot>
            </table>
          </div>

          @if($invoice->notes)
            <p class="text-muted mb-0"><strong>{{ __('Notes:') }}</strong> {{ $invoice->notes }}</p>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-4 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Plan') }}</h3>
        <div class="tile-body">
          <p class="mb-1"><strong>{{ $invoice->plan?->name ?? $hotel->plan?->name ?? '—' }}</strong></p>
          <p class="text-muted mb-0">{{ $invoice->plan?->billingLabel() ?? $hotel->plan?->billingLabel() ?? '—' }}</p>
        </div>
      </div>
    </div>
  </div>
@endsection
