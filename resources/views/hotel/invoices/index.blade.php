@extends('layouts.app')

@section('title', $ui['title'] ?? 'Invoices')

@push('styles')
  <style>
    .inv-summary {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      margin-bottom: 18px;
    }
    .inv-summary__card {
      background: #fff;
      border: 1px solid #e7e2dc;
      border-radius: 10px;
      padding: 14px 16px;
    }
    .inv-summary__label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .04em;
      color: #777;
      margin-bottom: 4px;
      font-weight: 700;
    }
    .inv-summary__value {
      font-size: 18px;
      font-weight: 700;
      color: #1a1a1a;
      margin: 0;
    }
    .inv-summary__value.is-due { color: #b45309; }
    .inv-summary__value.is-overdue { color: #940000; }
    .inv-summary__value.is-paid { color: #146c2e; }
    .inv-toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: end;
      margin-bottom: 14px;
    }
    .inv-toolbar .form-group { margin-bottom: 0; min-width: 140px; }
    .inv-toolbar label {
      display: block;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      color: #777;
      margin-bottom: 4px;
    }
    @media (max-width: 900px) {
      .inv-summary { grid-template-columns: 1fr 1fr; }
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-file-text-o"></i> {{ $ui['title'] ?? 'Invoices' }}</h1>
      <p>{{ $ui['intro'] ?? 'Subscription invoices for your hotel SaaS plan.' }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Invoices') }}</li>
    </ul>
  </div>

  @if(($summary['overdue'] ?? 0) > 0)
    <div class="alert alert-danger" role="alert">
      <strong>{{ __('Subscription overdue') }}.</strong>
      {{ __('Operational hotel tools stay locked until overdue invoices are cleared. Pay offline using the invoice details, then ask platform support to mark the invoice paid.') }}
      @php($support = app(\App\Services\PlatformSettingsService::class)->general())
      @if(!empty($support['support_email']))
        <span class="d-block mt-1">{{ __('Support') }}: <a href="mailto:{{ $support['support_email'] }}">{{ $support['support_email'] }}</a></span>
      @endif
    </div>
  @else
    <div class="alert alert-light border" role="status">
      {{ __('SaaS invoices are settled offline for now. Download or print an invoice, pay your platform contact, and they will mark it paid on your behalf.') }}
    </div>
  @endif

  <div class="inv-summary">
    <div class="inv-summary__card">
      <div class="inv-summary__label">{{ __('Invoices') }}</div>
      <p class="inv-summary__value">{{ number_format($summary['count']) }}</p>
    </div>
    <div class="inv-summary__card">
      <div class="inv-summary__label">{{ __('Paid') }}</div>
      <p class="inv-summary__value is-paid">{{ number_format($summary['paid'], 0) }} {{ $summary['currency'] }}</p>
    </div>
    <div class="inv-summary__card">
      <div class="inv-summary__label">{{ __('Due') }}</div>
      <p class="inv-summary__value is-due">{{ number_format($summary['due'], 0) }} {{ $summary['currency'] }}</p>
    </div>
    <div class="inv-summary__card">
      <div class="inv-summary__label">{{ __('Overdue') }}</div>
      <p class="inv-summary__value is-overdue">{{ number_format($summary['overdue'], 0) }} {{ $summary['currency'] }}</p>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title">
            {{ $hotel->plan?->name ?? 'Current' }} plan
            <small class="text-muted font-weight-normal">
              — {{ $hotel->plan?->billingLabel() ?? '—' }}
            </small>
          </h3>
        </div>
        <div class="tile-body">
          <form method="GET" action="{{ route('hotel.invoices.index') }}" class="inv-toolbar">
            <div class="form-group" style="flex:1; min-width:180px">
              <label for="search">{{ __('Search') }}</label>
              <input type="text" class="form-control" id="search" name="search"
                value="{{ $filters['search'] }}" placeholder="{{ __('Invoice number…') }}">
            </div>
            <div class="form-group">
              <label for="status">{{ __('Status') }}</label>
              <select class="form-control" id="status" name="status">
                <option value="">{{ __('All') }}</option>
                @foreach($ui['statuses'] ?? [] as $key => $meta)
                  <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $meta['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <label for="from_date">{{ __('From') }}</label>
              <input type="date" class="form-control" id="from_date" name="from_date" value="{{ $filters['from_date'] }}">
            </div>
            <div class="form-group">
              <label for="to_date">{{ __('To') }}</label>
              <input type="date" class="form-control" id="to_date" name="to_date" value="{{ $filters['to_date'] }}">
            </div>
            <div class="form-group">
              <label for="per_page">{{ __('Per page') }}</label>
              <select class="form-control" id="per_page" name="per_page">
                @foreach($ui['per_page_options'] ?? [20] as $n)
                  <option value="{{ $n }}" @selected((int) $filters['per_page'] === (int) $n)>{{ $n }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> {{ __('Filter') }}</button>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead>
                <tr>
                  @foreach($ui['columns'] ?? [] as $column)
                    <th>{{ $column['label'] }}</th>
                  @endforeach
                </tr>
              </thead>
              <tbody>
                @forelse($invoices as $invoice)
                  <tr>
                    <td><code>{{ $invoice->invoice_number }}</code></td>
                    <td>{{ $invoice->invoice_date?->format('d/m/Y') }}</td>
                    <td>{{ $invoice->periodLabel() }}</td>
                    <td>{{ $invoice->plan?->name ?? '—' }}</td>
                    <td><strong>{{ $invoice->amountLabel() }}</strong></td>
                    <td><span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                    <td class="text-nowrap">
                      <a href="{{ route('hotel.invoices.show', $invoice) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                      <a href="{{ route('hotel.invoices.print', $invoice) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">{{ __('Print') }}</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ count($ui['columns'] ?? [1,2,3,4,5,6,7]) }}" class="text-center text-muted py-4">
                      No invoices found for this hotel yet.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if($invoices->hasPages())
            <div class="mt-3">{{ $invoices->links() }}</div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
