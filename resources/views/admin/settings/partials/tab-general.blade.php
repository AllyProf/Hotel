<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="general">

  <h4 class="settings-section-title">{{ __('General') }}</h4>
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Application name') }}</label>
        <input type="text" name="app_name" class="form-control @error('app_name') is-invalid @enderror" value="{{ old('app_name', $general['app_name'] ?? '') }}" required>
        @error('app_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Default locale') }}</label>
        <select name="default_locale" class="form-control">
          <option value="en" @selected(old('default_locale', $general['default_locale'] ?? 'en') === 'en')>English</option>
          <option value="sw" @selected(old('default_locale', $general['default_locale'] ?? 'en') === 'sw')>Kiswahili</option>
        </select>
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Default currency') }}</label>
        <input type="text" name="default_currency" class="form-control" maxlength="3" value="{{ old('default_currency', $general['default_currency'] ?? 'TZS') }}" required>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Support email') }}</label>
        <input type="email" name="support_email" class="form-control" value="{{ old('support_email', $general['support_email'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Support phone') }}</label>
        <input type="text" name="support_phone" class="form-control" value="{{ old('support_phone', $general['support_phone'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Default timezone') }}</label>
        <select name="default_timezone" class="form-control">
          @foreach($timezones as $tz)
            <option value="{{ $tz }}" @selected(old('default_timezone', $general['default_timezone'] ?? '') === $tz)>{{ $tz }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Report timezone') }}</label>
        <select name="report_timezone" class="form-control">
          @foreach($timezones as $tz)
            <option value="{{ $tz }}" @selected(old('report_timezone', $general['report_timezone'] ?? '') === $tz)>{{ $tz }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>
