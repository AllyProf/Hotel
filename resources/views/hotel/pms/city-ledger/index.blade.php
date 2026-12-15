@extends('layouts.app')

@section('title', __('City Ledger'))

@section('content')
  @php $w = $workspace; @endphp

  <div class="app-title">
    <div>
      <h1><i class="fa fa-building"></i> {{ __('City Ledger') }}</h1>
      <p>{{ __('Company receivables (AR) — Enterprise bill-to-company control.') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('City Ledger') }}</li>
    </ul>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="row mb-3">
    <div class="col-md-4">
      <div class="tile p-3 mb-0">
        <div class="text-muted text-uppercase small font-weight-bold">{{ __('Total AR outstanding') }}</div>
        <div class="h3 mb-0 mt-1">{{ number_format($w['total_ar'], 2) }} {{ $hotel->currency }}</div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-7 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Company balances') }}</h3>
        <div class="tile-body">
          <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
              <thead>
                <tr>
                  <th>{{ __('Company') }}</th>
                  <th class="text-right">{{ __('Balance') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($w['balances'] as $row)
                  <tr class="{{ $row['balance'] > 0.009 ? '' : 'text-muted' }}">
                    <td>{{ $row['company']->name }}</td>
                    <td class="text-right">{{ number_format($row['balance'], 2) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="2" class="text-muted">{{ __('No companies yet.') }}</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="tile">
        <h3 class="tile-title">{{ __('Recent ledger entries') }}</h3>
        <div class="tile-body">
          @forelse($w['recent'] as $entry)
            <div class="border-bottom py-2 d-flex justify-content-between">
              <div>
                <strong>{{ $entry->company?->name }}</strong>
                <div class="small text-muted">
                  {{ ucfirst($entry->type) }}
                  @if($entry->reference) · {{ $entry->reference }} @endif
                  · {{ $entry->description }}
                  · {{ optional($entry->posted_at)->format('d M H:i') }}
                </div>
              </div>
              <strong class="{{ (float) $entry->amount < 0 ? 'text-success' : '' }}">
                {{ number_format((float) $entry->amount, 2) }}
              </strong>
            </div>
          @empty
            <p class="text-muted mb-0">{{ __('No city ledger activity yet. Bill-to-company checkouts will post here.') }}</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-lg-5 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Record company payment') }}</h3>
        <div class="tile-body">
          <form method="POST" action="{{ route('hotel.city-ledger.payments.store') }}">
            @csrf
            <div class="form-group">
              <label>{{ __('Company') }} *</label>
              <select name="hotel_company_id" class="form-control" required>
                <option value="">{{ __('Select…') }}</option>
                @foreach($w['companies'] as $company)
                  <option value="{{ $company->id }}" @selected(old('hotel_company_id') == $company->id)>{{ $company->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <label>{{ __('Amount') }} *</label>
              <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required>
            </div>
            <div class="form-group">
              <label>{{ __('Reference') }}</label>
              <input type="text" name="reference" class="form-control" value="{{ old('reference') }}" maxlength="80">
            </div>
            <div class="form-group">
              <label>{{ __('Notes') }}</label>
              <input type="text" name="description" class="form-control" value="{{ old('description') }}" maxlength="255">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> {{ __('Post payment') }}</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
