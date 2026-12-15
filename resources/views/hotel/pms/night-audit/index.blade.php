@extends('layouts.app')

@section('title', __('Night Audit'))

@section('content')
  @php
    $w = $workspace;
  @endphp

  <div class="app-title">
    <div>
      <h1><i class="fa fa-moon-o"></i> {{ __('Night Audit') }}</h1>
      <p>{{ __('Close the hotel business day — the ritual that keeps real front offices honest.') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('Night Audit') }}</li>
    </ul>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 pl-3">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row mb-3">
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="tile p-3 mb-0">
        <div class="text-muted text-uppercase small font-weight-bold">{{ __('Business date') }}</div>
        <div class="h4 mb-0 mt-1">{{ $w['business_date_label'] }}</div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="tile p-3 mb-0">
        <div class="text-muted text-uppercase small font-weight-bold">{{ __('In-house') }}</div>
        <div class="h4 mb-0 mt-1">{{ $w['in_house'] }}</div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="tile p-3 mb-0">
        <div class="text-muted text-uppercase small font-weight-bold">{{ __('Arrivals / Departures') }}</div>
        <div class="h4 mb-0 mt-1">{{ $w['arrivals'] }} / {{ $w['departures'] }}</div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="tile p-3 mb-0">
        <div class="text-muted text-uppercase small font-weight-bold">{{ __('Folio today') }}</div>
        <div class="h5 mb-0 mt-1">
          @if($w['has_folio_ledger'])
            +{{ number_format($w['ledger_charges'], 2) }} / −{{ number_format($w['ledger_payments'], 2) }}
          @else
            <span class="text-muted">{{ __('Ledger on Pro+') }}</span>
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-8 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Exceptions') }}</h3>
        <div class="tile-body">
          @foreach($w['exceptions'] as $ex)
            <div class="border rounded p-3 mb-3 {{ $ex['blocking'] && $ex['count'] > 0 ? 'border-danger' : '' }}">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>
                  {{ $ex['label'] }}
                  @if($ex['blocking'] && $ex['count'] > 0)
                    <span class="badge badge-danger">{{ __('Blocking') }}</span>
                  @endif
                </strong>
                <span class="badge badge-secondary">{{ $ex['count'] }}</span>
              </div>
              @if($ex['count'] === 0)
                <p class="text-muted mb-0 small">{{ __('Clear') }}</p>
              @else
                <ul class="mb-0 pl-3">
                  @foreach($ex['items'] as $item)
                    <li class="mb-1">
                      <a href="{{ $item['url'] }}">{{ $item['booking_id'] }}</a>
                      — {{ $item['guest'] }}
                      <span class="text-muted">({{ $item['detail'] }})</span>
                    </li>
                  @endforeach
                </ul>
                @if(($ex['code'] ?? '') === 'no_shows')
                  <form method="POST" action="{{ route('hotel.night-audit.mark-no-shows') }}" class="mt-3" onsubmit="return confirm(@json(__('Mark all listed bookings as no-show?')));">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-dark">
                      <i class="fa fa-user-times"></i> {{ __('Mark all as no-show') }}
                    </button>
                  </form>
                @endif
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="col-lg-4 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Close day') }}</h3>
        <div class="tile-body">
          <p class="text-muted">
            {{ __('Closing posts room-night charges (when folio ledger is on), stores the audit snapshot, and rolls the property to the next business date.') }}
          </p>
          @if($w['has_closed_day_lock'])
            <p class="small text-info mb-3">
              <i class="fa fa-lock"></i>
              {{ __('Enterprise lock: after close, folio postings on this date are blocked.') }}
            </p>
          @endif

          <form method="POST" action="{{ route('hotel.night-audit.close') }}" onsubmit="return confirm(@json(__('Close business day :date?', ['date' => $w['business_date_label']])));">
            @csrf
            @if($w['blocking_count'] > 0)
              <div class="alert alert-warning small">
                {{ __('There are :n blocking exception(s). Resolve them, or force close if a manager authorizes it.', ['n' => $w['blocking_count']]) }}
              </div>
              <label class="animated-checkbox d-block mb-3">
                <input type="checkbox" name="force" value="1">
                <span class="label-text">{{ __('Force close anyway') }}</span>
              </label>
            @endif
            <button type="submit" class="btn btn-primary btn-block">
              <i class="fa fa-check"></i> {{ __('Close business day') }}
            </button>
          </form>
        </div>
      </div>

      <div class="tile">
        <h3 class="tile-title">{{ __('Recent closes') }}</h3>
        <div class="tile-body">
          @forelse($w['recent_closes'] as $close)
            <div class="d-flex justify-content-between border-bottom py-2">
              <div>
                <strong>{{ optional($close->business_date)->format('d M Y') }}</strong>
                <div class="small text-muted">
                  {{ __('Rooms') }} {{ $close->rooms_occupied }}
                  · {{ __('Rev') }} {{ number_format((float) $close->room_revenue, 0) }}
                </div>
              </div>
              <span class="badge badge-success align-self-center">{{ __('Closed') }}</span>
            </div>
          @empty
            <p class="text-muted mb-0">{{ __('No closed days yet.') }}</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
