<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="security">

  <h4 class="settings-section-title">{{ __('Two-factor authentication') }}</h4>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="two_factor_platform_owner" value="1" @checked(old('two_factor_platform_owner', $security['two_factor_platform_owner'] ?? true))> {{ __('Require 2FA for platform owners') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="two_factor_hotel_admin" value="1" @checked(old('two_factor_hotel_admin', $security['two_factor_hotel_admin'] ?? true))> {{ __('Require 2FA for hotel admins') }}</label>
  </div>

  <h4 class="settings-section-title">{{ __('Session & passwords') }}</h4>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Session lifetime (minutes)') }}</label>
        <input type="number" name="session_lifetime_minutes" class="form-control" min="15" max="10080" value="{{ old('session_lifetime_minutes', $security['session_lifetime_minutes'] ?? 120) }}" required>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Minimum password length') }}</label>
        <input type="number" name="password_min_length" class="form-control" min="6" max="32" value="{{ old('password_min_length', $security['password_min_length'] ?? 8) }}" required>
      </div>
    </div>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="password_require_mixed_case" value="1" @checked(old('password_require_mixed_case', $security['password_require_mixed_case'] ?? true))> {{ __('Require mixed case') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="password_require_numbers" value="1" @checked(old('password_require_numbers', $security['password_require_numbers'] ?? true))> {{ __('Require numbers') }}</label>
  </div>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="password_require_uncompromised" value="1" @checked(old('password_require_uncompromised', $security['password_require_uncompromised'] ?? true))> {{ __('Reject compromised passwords') }}</label>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>
