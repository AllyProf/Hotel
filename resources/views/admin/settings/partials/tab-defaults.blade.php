@php
  $ops = $hotelDefaults['operations'] ?? [];
  $guest = $hotelDefaults['guest'] ?? [];
@endphp
<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="defaults">

  <p class="text-muted">{{ __('Applied when a new hotel account is created (operations & guest experience starters). Existing hotels are not changed.') }}</p>

  <h4 class="settings-section-title">{{ __('Operations defaults') }}</h4>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="d-block"><input type="checkbox" name="tax_inclusive" value="1" @checked(old('tax_inclusive', $ops['tax_inclusive'] ?? true))> {{ __('Tax inclusive rates') }}</label>
      </div>
      <div class="form-group">
        <label class="d-block"><input type="checkbox" name="deposit_required" value="1" @checked(old('deposit_required', $ops['deposit_required'] ?? false))> {{ __('Deposit required') }}</label>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Deposit %') }}</label>
        <input type="number" step="0.01" name="deposit_percent" class="form-control" value="{{ old('deposit_percent', $ops['deposit_percent'] ?? 0) }}">
      </div>
      <div class="form-group">
        <label class="control-label">{{ __('Cancellation window (hours)') }}</label>
        <input type="number" name="cancellation_hours" class="form-control" value="{{ old('cancellation_hours', $ops['cancellation_hours'] ?? 24) }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('No-show fee %') }}</label>
        <input type="number" step="0.01" name="no_show_fee_percent" class="form-control" value="{{ old('no_show_fee_percent', $ops['no_show_fee_percent'] ?? 100) }}">
      </div>
      <div class="form-group">
        <label class="control-label">{{ __('HK turnaround (hours)') }}</label>
        <input type="number" name="housekeeping_turnaround_hours" class="form-control" value="{{ old('housekeeping_turnaround_hours', $ops['housekeeping_turnaround_hours'] ?? 2) }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Default locale') }}</label>
        <select name="default_locale" class="form-control">
          <option value="en" @selected(old('default_locale', $ops['default_locale'] ?? 'en') === 'en')>English</option>
          <option value="sw" @selected(old('default_locale', $ops['default_locale'] ?? 'en') === 'sw')>Kiswahili</option>
        </select>
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Guest experience defaults') }}</h4>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="send_confirmation_email" value="1" @checked(old('send_confirmation_email', $guest['send_confirmation_email'] ?? true))> {{ __('Send confirmation email') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="send_confirmation_sms" value="1" @checked(old('send_confirmation_sms', $guest['send_confirmation_sms'] ?? false))> {{ __('Send confirmation SMS') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="pets_allowed" value="1" @checked(old('pets_allowed', $guest['pets_allowed'] ?? false))> {{ __('Pets allowed') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="smoking_allowed" value="1" @checked(old('smoking_allowed', $guest['smoking_allowed'] ?? false))> {{ __('Smoking allowed') }}</label>
  </div>
  <div class="form-group">
    <label class="control-label">{{ __('Welcome message') }}</label>
    <textarea name="welcome_message" class="form-control" rows="3">{{ old('welcome_message', $guest['welcome_message'] ?? '') }}</textarea>
  </div>
  <div class="form-group">
    <label class="control-label">{{ __('House rules') }}</label>
    <textarea name="house_rules" class="form-control" rows="4">{{ old('house_rules', $guest['house_rules'] ?? '') }}</textarea>
  </div>
  <div class="form-group">
    <label class="control-label">{{ __('Children policy') }}</label>
    <textarea name="children_policy" class="form-control" rows="3">{{ old('children_policy', $guest['children_policy'] ?? '') }}</textarea>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>
