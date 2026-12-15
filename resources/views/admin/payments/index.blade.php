@extends('layouts.app')

@section('title', __('Payments'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-money"></i> {{ __('Payments') }}</h1>
      <p>{{ __('SaaS subscription invoices across all hotels') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Payments') }}</li>
    </ul>
  </div>

  <div class="row mb-3">
    <div class="col-6 col-md-4 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Paid') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['paid'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Collected') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-4 mb-3 mb-md-0">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Due') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['due'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Awaiting payment') }}</div>
      </div>
    </div>
    <div class="col-6 col-md-4">
      <div class="hd-stat is-brand">
        <div class="hd-stat__label">{{ __('Overdue') }}</div>
        <div class="hd-stat__value">{{ number_format($summary['overdue'], 0) }}</div>
        <div class="hd-stat__sub">{{ __('Past due') }}</div>
      </div>
    </div>
  </div>

  <div class="tile">
    <div class="tile-body">
      <form method="GET" class="form-row align-items-end mb-3">
        <div class="form-group col-md-4">
          <label>{{ __('Hotel') }}</label>
          <select name="hotel_id" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($hotels as $hotel)
              <option value="{{ $hotel->id }}" @selected((string) request('hotel_id') === (string) $hotel->id)>{{ $hotel->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Status') }}</label>
          <select name="status" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach(['paid','due','overdue','cancelled'] as $st)
              <option value="{{ $st }}" @selected(request('status') === $st)>{{ __(ucfirst($st)) }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <button class="btn btn-primary btn-block" type="submit">{{ __('Filter') }}</button>
        </div>
        <div class="form-group col-md-3">
          <a class="btn btn-outline-secondary btn-block" href="{{ route('admin.payments.export', request()->query()) }}"><i class="fa fa-download"></i> {{ __('Export CSV') }}</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover table-bordered">
          <thead>
            <tr>
              <th>{{ __('Invoice') }}</th>
              <th>{{ __('Hotel') }}</th>
              <th>{{ __('Plan') }}</th>
              <th>{{ __('Period') }}</th>
              <th>{{ __('Total') }}</th>
              <th>{{ __('Status') }}</th>
              <th>{{ __('Update') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($invoices as $invoice)
              <tr>
                <td>{{ $invoice->invoice_number }}</td>
                <td>{{ $invoice->hotel?->name ?? '—' }}</td>
                <td>{{ $invoice->plan?->name ?? '—' }}</td>
                <td>{{ $invoice->periodLabel() }}</td>
                <td>{{ $invoice->amountLabel() }}</td>
                <td><span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                <td style="min-width:220px;">
                  <form method="POST" action="{{ route('admin.payments.update', $invoice) }}" class="form-inline">
                    @csrf
                    @method('PUT')
                    <select name="status" class="form-control form-control-sm mr-1">
                      @foreach(['paid','due','overdue','cancelled'] as $st)
                        <option value="{{ $st }}" @selected($invoice->status === $st)>{{ __(ucfirst($st)) }}</option>
                      @endforeach
                    </select>
                    <input type="text" name="payment_method" class="form-control form-control-sm mr-1" style="width:90px;" placeholder="{{ __('Method') }}" value="{{ $invoice->payment_method }}">
                    <button class="btn btn-sm btn-primary" type="submit">{{ __('Save') }}</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted">{{ __('No invoices found.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $invoices->links() }}
    </div>
  </div>
@endsection
