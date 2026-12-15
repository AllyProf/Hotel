@extends('layouts.app')

@section('title', __('BE Coupons — Booking Engine'))

@push('styles')
  @include('hotel.booking-engine.partials._layout-styles')
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-tag"></i> {{ __('BE Coupons') }}</h1>
      <p>{{ __('Promo codes for your direct booking engine') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('BE Coupons') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        @include('hotel.booking-engine.partials._subnav')

        <h3 class="tile-title">{{ __('Add coupon') }}</h3>
        <div class="tile-body pb-0">
          <form method="POST" action="{{ route('hotel.booking-engine.coupons.store') }}" class="mb-4">
            @csrf
            <div class="row align-items-end">
              <div class="col-md-2">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Code') }}</label>
                  <input type="text" name="code" class="form-control" value="{{ old('code') }}" required maxlength="40" style="text-transform:uppercase;">
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Type') }}</label>
                  <select name="discount_type" class="form-control">
                    <option value="percent" {{ old('discount_type', 'percent') === 'percent' ? 'selected' : '' }}>{{ __('Percent') }}</option>
                    <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>{{ __('Fixed amount') }}</option>
                  </select>
                </div>
              </div>
              <div class="col-md-1">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Value') }}</label>
                  <input type="number" step="0.01" min="0" name="discount_value" class="form-control" value="{{ old('discount_value', '10') }}" required>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Valid from') }}</label>
                  <input type="date" name="valid_from" class="form-control" value="{{ old('valid_from') }}">
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Valid to') }}</label>
                  <input type="date" name="valid_to" class="form-control" value="{{ old('valid_to') }}">
                </div>
              </div>
              <div class="col-md-1">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Min stay') }}</label>
                  <input type="number" min="0" name="min_stay" class="form-control" value="{{ old('min_stay', 0) }}">
                </div>
              </div>
              <div class="col-md-1">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Max uses') }}</label>
                  <input type="number" min="0" name="max_redemptions" class="form-control" value="{{ old('max_redemptions', 0) }}" title="{{ __('0 = unlimited') }}">
                </div>
              </div>
              <div class="col-md-1">
                <div class="form-group mb-md-0">
                  <label class="control-label">{{ __('Guest') }}</label>
                  <select name="guest_type" class="form-control">
                    <option value="any" {{ old('guest_type', 'any') === 'any' ? 'selected' : '' }}>{{ __('Any') }}</option>
                    <option value="local" {{ old('guest_type') === 'local' ? 'selected' : '' }}>{{ __('Local') }}</option>
                    <option value="international" {{ old('guest_type') === 'international' ? 'selected' : '' }}>{{ __('Intl') }}</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="row align-items-center mt-2">
              <div class="col-md-9">
                <p class="text-muted small mb-0">{{ __('Max uses 0 = unlimited. Guest limits apply when guests book as local or international.') }}</p>
              </div>
              <div class="col-md-3 text-right">
                <label class="animated-checkbox d-inline-block mr-3 mb-0">
                  <input type="checkbox" name="active" value="1" {{ old('active', true) ? 'checked' : '' }}>
                  <span class="label-text">{{ __('Active') }}</span>
                </label>
                <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> {{ __('Add') }}</button>
              </div>
            </div>
          </form>
        </div>

        <h3 class="tile-title mt-3">{{ __('Coupons') }}</h3>
        <div class="tile-body">
          @forelse($coupons as $coupon)
            @php
              $used = (int) ($coupon['redemptions'] ?? 0);
              $maxUses = (int) ($coupon['max_redemptions'] ?? 0);
              $usageLabel = $maxUses > 0 ? $used.'/'.$maxUses : (string) $used;
            @endphp
            <div class="border rounded p-3 mb-3">
              <form method="POST" action="{{ route('hotel.booking-engine.coupons.update', $coupon['id']) }}" class="mb-0">
                @csrf
                @method('PUT')
                <div class="row align-items-end">
                  <div class="col-md-2">
                    <label class="control-label small text-muted">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control form-control-sm" value="{{ $coupon['code'] ?? '' }}" required>
                  </div>
                  <div class="col-md-1">
                    <label class="control-label small text-muted">{{ __('Type') }}</label>
                    <select name="discount_type" class="form-control form-control-sm">
                      <option value="percent" {{ ($coupon['discount_type'] ?? '') === 'percent' ? 'selected' : '' }}>{{ __('Percent') }}</option>
                      <option value="fixed" {{ ($coupon['discount_type'] ?? '') === 'fixed' ? 'selected' : '' }}>{{ __('Fixed') }}</option>
                    </select>
                  </div>
                  <div class="col-md-1">
                    <label class="control-label small text-muted">{{ __('Value') }}</label>
                    <input type="number" step="0.01" min="0" name="discount_value" class="form-control form-control-sm" value="{{ $coupon['discount_value'] ?? 0 }}">
                  </div>
                  <div class="col-md-2">
                    <label class="control-label small text-muted">{{ __('From') }}</label>
                    <input type="date" name="valid_from" class="form-control form-control-sm" value="{{ $coupon['valid_from'] ?? '' }}">
                  </div>
                  <div class="col-md-2">
                    <label class="control-label small text-muted">{{ __('To') }}</label>
                    <input type="date" name="valid_to" class="form-control form-control-sm" value="{{ $coupon['valid_to'] ?? '' }}">
                  </div>
                  <div class="col-md-1">
                    <label class="control-label small text-muted">{{ __('Min stay') }}</label>
                    <input type="number" min="0" name="min_stay" class="form-control form-control-sm" value="{{ $coupon['min_stay'] ?? 0 }}">
                  </div>
                  <div class="col-md-1">
                    <label class="control-label small text-muted">{{ __('Max uses') }}</label>
                    <input type="number" min="0" name="max_redemptions" class="form-control form-control-sm" value="{{ $coupon['max_redemptions'] ?? 0 }}">
                  </div>
                  <div class="col-md-1">
                    <label class="control-label small text-muted">{{ __('Guest') }}</label>
                    <select name="guest_type" class="form-control form-control-sm">
                      <option value="any" {{ ($coupon['guest_type'] ?? 'any') === 'any' ? 'selected' : '' }}>{{ __('Any') }}</option>
                      <option value="local" {{ ($coupon['guest_type'] ?? '') === 'local' ? 'selected' : '' }}>{{ __('Local') }}</option>
                      <option value="international" {{ ($coupon['guest_type'] ?? '') === 'international' ? 'selected' : '' }}>{{ __('Intl') }}</option>
                    </select>
                  </div>
                  <div class="col-md-1 text-right">
                    <label class="animated-checkbox d-block mb-1">
                      <input type="checkbox" name="active" value="1" {{ ($coupon['active'] ?? true) ? 'checked' : '' }}>
                      <span class="label-text">{{ __('Active') }}</span>
                    </label>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('Save') }}</button>
                  </div>
                </div>
              </form>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="small text-muted">{{ __('Used') }}: {{ $usageLabel }}{{ $maxUses === 0 ? ' ('.__('unlimited').')' : '' }}</span>
                <form method="POST" action="{{ route('hotel.booking-engine.coupons.destroy', $coupon['id']) }}" class="mb-0" onsubmit="return confirm(@json(__('Remove this coupon?')));">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                </form>
              </div>
            </div>
          @empty
            <p class="text-muted mb-0">{{ __('No coupons yet. Add one above.') }}</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
