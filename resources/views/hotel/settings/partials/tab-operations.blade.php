@php
  $operations = array_merge(
    app(\App\Services\HotelSettingsService::class)->defaultOperations(),
    is_array($settings->operations) ? $settings->operations : []
  );
  $pms = is_array($settings->pms) ? $settings->pms : [];
@endphp
<form action="{{ route('hotel.settings.update') }}" method="POST">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="operations">

  <h4 class="settings-section-title">{{ __('Tax & deposits') }}</h4>
  <p class="text-muted mb-3">{{ __('Used for quotes, invoices, and reservation payment rules. Room VAT % is managed under PMS Setting.') }}</p>
  <div class="row">
    <div class="col-md-4">
      <label class="animated-checkbox d-block mt-4">
        <input type="checkbox" name="tax_inclusive" value="1" {{ !empty($operations['tax_inclusive']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Rates are tax-inclusive') }}</span>
      </label>
    </div>
    <div class="col-md-4">
      <label class="animated-checkbox d-block mt-4">
        <input type="checkbox" name="deposit_required" value="1" {{ !empty($operations['deposit_required']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Require deposit on booking') }}</span>
      </label>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Deposit percent') }}</label>
        <input class="form-control" type="number" step="0.01" min="0" max="100" name="deposit_percent" value="{{ old('deposit_percent', $operations['deposit_percent'] ?? 0) }}">
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Cancellation & no-show') }}</h4>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Free cancellation window (hours)') }}</label>
        <input class="form-control" type="number" min="0" max="720" name="cancellation_hours" value="{{ old('cancellation_hours', $operations['cancellation_hours'] ?? 24) }}">
        <small class="text-muted">{{ __('Hours before check-in when guests may cancel free of charge.') }}</small>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('No-show fee (%)') }}</label>
        <input class="form-control" type="number" step="0.01" min="0" max="100" name="no_show_fee_percent" value="{{ old('no_show_fee_percent', $operations['no_show_fee_percent'] ?? 100) }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Housekeeping turnaround (hours)') }}</label>
        <input class="form-control" type="number" step="0.5" min="0" max="48" name="housekeeping_turnaround_hours" value="{{ old('housekeeping_turnaround_hours', $operations['housekeeping_turnaround_hours'] ?? 2) }}">
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Defaults') }}</h4>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Default staff language') }}</label>
        @php $locale = old('default_locale', $operations['default_locale'] ?? 'en'); @endphp
        <select class="form-control" name="default_locale">
          <option value="en" {{ $locale === 'en' ? 'selected' : '' }}>English</option>
          <option value="sw" {{ $locale === 'sw' ? 'selected' : '' }}>Kiswahili</option>
        </select>
      </div>
    </div>
    <div class="col-md-8">
      <div class="alert alert-light border mb-0 mt-4">
        <strong>{{ __('Front desk times') }}:</strong>
        {{ __('Check-in') }} {{ $pms['front_desk_checkin_time'] ?? '14:00' }}
        · {{ __('Check-out') }} {{ $pms['front_desk_checkout_time'] ?? '11:00' }}
        · {{ __('Night audit') }} {{ $pms['night_audit_time'] ?? '05:00' }}
        — <a href="{{ route('hotel.settings.index', ['tab' => 'pms']) }}">{{ __('Edit in PMS Setting') }}</a>
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save Operations') }}</button>
  </div>
</form>
