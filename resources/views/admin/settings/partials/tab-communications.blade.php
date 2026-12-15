<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="communications">

  <h4 class="settings-section-title">{{ __('Email') }}</h4>
  <p class="text-muted">{{ __('Overrides the default From name/address used for platform mail (2FA, tickets, etc.). SMTP still comes from .env.') }}</p>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('From name') }}</label>
        <input type="text" name="mail_from_name" class="form-control" value="{{ old('mail_from_name', $communications['mail_from_name'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('From address') }}</label>
        <input type="email" name="mail_from_address" class="form-control" value="{{ old('mail_from_address', $communications['mail_from_address'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Reply-To') }}</label>
        <input type="email" name="mail_reply_to" class="form-control" value="{{ old('mail_reply_to', $communications['mail_reply_to'] ?? '') }}">
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('SMS (optional)') }}</h4>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="sms_enabled" value="1" @checked(old('sms_enabled', $communications['sms_enabled'] ?? false))> {{ __('Enable SMS provider') }}</label>
  </div>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Provider') }}</label>
        <input type="text" name="sms_provider" class="form-control" value="{{ old('sms_provider', $communications['sms_provider'] ?? '') }}" placeholder="e.g. Africa's Talking">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Sender ID') }}</label>
        <input type="text" name="sms_sender_id" class="form-control" value="{{ old('sms_sender_id', $communications['sms_sender_id'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('API key') }}</label>
        <input type="password" name="sms_api_key" class="form-control" autocomplete="new-password" placeholder="{{ !empty($communications['has_sms_api_key']) ? __('•••••••• (leave blank to keep)') : '' }}">
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>
