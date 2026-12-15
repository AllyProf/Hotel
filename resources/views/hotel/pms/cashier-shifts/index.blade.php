@extends('layouts.app')

@section('title', __('Cashier Shift'))

@section('content')
  @php $w = $workspace; $open = $w['open_shift']; $exp = $w['expected']; @endphp

  <div class="app-title">
    <div>
      <h1><i class="fa fa-exchange"></i> {{ __('Cashier Shift') }}</h1>
      <p>
        {{ __('Open and close the front-desk drawer — Enterprise handover control.') }}
        @if(($hotel ?? auth()->user()?->hotel)?->hasFeature('physical_security_management'))
          ·
          <a href="{{ route('hotel.security.shifts.index') }}">{{ __('Guard shifts (Physical Security)') }}</a>
        @endif
      </p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('Cashier Shift') }}</li>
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

  <div class="row">
    <div class="col-lg-7 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Current shift') }}</h3>
        <div class="tile-body">
          <p class="text-muted mb-3">{{ __('Business date') }}: <strong>{{ $w['business_date_label'] }}</strong></p>

          @if($open)
            <div class="alert alert-success">
              {{ __('Open since :when by :who', [
                'when' => optional($open->opened_at)->format('d M Y H:i'),
                'who' => $open->opener?->name ?? __('Staff'),
              ]) }}
              · {{ __('Float') }}: {{ number_format((float) $open->opening_float, 2) }}
            </div>

            <div class="row mb-3">
              <div class="col-sm-3"><div class="border rounded p-2 text-center"><div class="small text-muted">{{ __('Cash') }}</div><strong>{{ number_format($exp['cash'], 2) }}</strong></div></div>
              <div class="col-sm-3"><div class="border rounded p-2 text-center"><div class="small text-muted">{{ __('Card') }}</div><strong>{{ number_format($exp['card'], 2) }}</strong></div></div>
              <div class="col-sm-3"><div class="border rounded p-2 text-center"><div class="small text-muted">{{ __('Transfer') }}</div><strong>{{ number_format($exp['transfer'], 2) }}</strong></div></div>
              <div class="col-sm-3"><div class="border rounded p-2 text-center"><div class="small text-muted">{{ __('Other') }}</div><strong>{{ number_format($exp['other'], 2) }}</strong></div></div>
            </div>

            @if($exp['payments']->isNotEmpty())
              <h5 class="mb-2">{{ __('Payments this shift') }}</h5>
              <ul class="pl-3 mb-3" style="font-size:13px;">
                @foreach($exp['payments'] as $p)
                  <li>{{ $p['when'] }} — {{ $p['label'] }} · {{ number_format((float) $p['amount'], 2) }}</li>
                @endforeach
              </ul>
            @endif

            <form method="POST" action="{{ route('hotel.cashier-shifts.close') }}" onsubmit="return confirm(@json(__('Close this cashier shift?')));">
              @csrf
              <div class="form-group">
                <label>{{ __('Cash counted in drawer') }} *</label>
                <input type="number" step="0.01" min="0" name="closing_cash_counted" class="form-control" required
                  value="{{ old('closing_cash_counted', number_format((float) $open->opening_float + $exp['cash'], 2, '.', '')) }}">
                <small class="text-muted">{{ __('Expected cash (float + cash payments): :amt', ['amt' => number_format((float) $open->opening_float + $exp['cash'], 2)]) }}</small>
              </div>
              <div class="form-group">
                <label>{{ __('Handover notes') }}</label>
                <textarea name="closing_notes" class="form-control" rows="2">{{ old('closing_notes') }}</textarea>
              </div>
              <button type="submit" class="btn btn-primary"><i class="fa fa-lock"></i> {{ __('Close shift') }}</button>
            </form>
          @else
            <p class="text-muted">{{ __('No open shift. Open one before taking payments for a clean handover.') }}</p>
            <form method="POST" action="{{ route('hotel.cashier-shifts.open') }}">
              @csrf
              <div class="form-group">
                <label>{{ __('Opening float') }}</label>
                <input type="number" step="0.01" min="0" name="opening_float" class="form-control" value="{{ old('opening_float', '0') }}">
              </div>
              <div class="form-group">
                <label>{{ __('Notes') }}</label>
                <textarea name="opening_notes" class="form-control" rows="2">{{ old('opening_notes') }}</textarea>
              </div>
              <button type="submit" class="btn btn-primary"><i class="fa fa-unlock"></i> {{ __('Open shift') }}</button>
            </form>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-5 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Recent shifts') }}</h3>
        <div class="tile-body">
          @forelse($w['recent'] as $shift)
            <div class="border-bottom py-2">
              <div class="d-flex justify-content-between">
                <strong>#{{ $shift->id }} · {{ optional($shift->opened_at)->format('d M H:i') }}</strong>
                <span class="badge badge-{{ $shift->isOpen() ? 'success' : 'secondary' }}">{{ ucfirst($shift->status) }}</span>
              </div>
              <div class="small text-muted">
                {{ $shift->opener?->name }}
                @if($shift->closed_at)
                  → {{ $shift->closer?->name }} · {{ __('Var') }} {{ number_format((float) $shift->cash_variance, 2) }}
                @endif
              </div>
            </div>
          @empty
            <p class="text-muted mb-0">{{ __('No shifts yet.') }}</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
