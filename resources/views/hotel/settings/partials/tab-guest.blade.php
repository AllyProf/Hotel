@php
  $guestService = app(\App\Services\HotelSettingsService::class);
  $guest = $guestService->guestForDisplay($hotel);
@endphp
<form action="{{ route('hotel.settings.update') }}" method="POST">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="guest">

  <h4 class="settings-section-title">{{ __('Guest communications') }}</h4>
  <div class="row mb-3">
    <div class="col-md-6">
      <label class="animated-checkbox d-block">
        <input type="checkbox" name="send_confirmation_email" value="1" {{ !empty($guest['send_confirmation_email']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Send booking confirmation email') }}</span>
      </label>
    </div>
    <div class="col-md-6">
      <label class="animated-checkbox d-block">
        <input type="checkbox" name="send_confirmation_sms" value="1" {{ !empty($guest['send_confirmation_sms']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Send booking confirmation SMS') }}</span>
      </label>
    </div>
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('Welcome message') }}</label>
    <textarea class="form-control" rows="3" name="welcome_message" placeholder="{{ __('Shown on confirmations and guest-facing materials') }}">{{ old('welcome_message', $guest['welcome_message'] ?? '') }}</textarea>
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('House rules') }}</label>
    <textarea class="form-control" rows="4" name="house_rules">{{ old('house_rules', $guest['house_rules'] ?? '') }}</textarea>
  </div>

  <h4 class="settings-section-title">{{ __('Wi‑Fi') }}</h4>
  <p class="text-muted mb-3">{{ __('Quick reference for front desk. Not shown publicly unless you choose to publish it.') }}</p>
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Network name (SSID)') }}</label>
        <input class="form-control" type="text" name="wifi_ssid" value="{{ old('wifi_ssid', $guest['wifi_ssid'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Password') }}</label>
        <input class="form-control" type="text" name="wifi_password" value="{{ old('wifi_password', $guest['wifi_password'] ?? '') }}">
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Policies') }}</h4>
  <div class="row mb-3">
    <div class="col-md-6">
      <label class="animated-checkbox d-block">
        <input type="checkbox" name="pets_allowed" value="1" {{ !empty($guest['pets_allowed']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Pets allowed') }}</span>
      </label>
    </div>
    <div class="col-md-6">
      <label class="animated-checkbox d-block">
        <input type="checkbox" name="smoking_allowed" value="1" {{ !empty($guest['smoking_allowed']) ? 'checked' : '' }}>
        <span class="label-text">{{ __('Smoking allowed') }}</span>
      </label>
    </div>
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('Pets policy') }}</label>
    <textarea class="form-control" rows="2" name="pets_policy">{{ old('pets_policy', $guest['pets_policy'] ?? '') }}</textarea>
  </div>
  <div class="form-group">
    <label class="control-label">{{ __('Smoking policy') }}</label>
    <textarea class="form-control" rows="2" name="smoking_policy">{{ old('smoking_policy', $guest['smoking_policy'] ?? '') }}</textarea>
  </div>
  <div class="form-group">
    <label class="control-label">{{ __('Children policy') }}</label>
    <textarea class="form-control" rows="2" name="children_policy">{{ old('children_policy', $guest['children_policy'] ?? '') }}</textarea>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save Guest experience') }}</button>
  </div>
</form>
