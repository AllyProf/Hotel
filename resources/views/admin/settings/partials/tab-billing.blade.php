<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="billing">

  <h4 class="settings-section-title">{{ __('SaaS billing defaults') }}</h4>
  <p class="text-muted">{{ __('Used for platform subscription invoices. Plan prices stay under Subscriptions.') }}</p>
  <div class="row">
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Invoice prefix') }}</label>
        <input type="text" name="invoice_prefix" class="form-control" value="{{ old('invoice_prefix', $billing['invoice_prefix'] ?? 'SAAS') }}" required>
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Default currency') }}</label>
        <input type="text" name="default_currency" class="form-control" maxlength="3" value="{{ old('default_currency', $billing['default_currency'] ?? 'TZS') }}" required>
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Tax label') }}</label>
        <input type="text" name="tax_label" class="form-control" value="{{ old('tax_label', $billing['tax_label'] ?? 'VAT') }}" required>
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Tax %') }}</label>
        <input type="number" step="0.01" name="tax_percent" class="form-control" value="{{ old('tax_percent', $billing['tax_percent'] ?? 0) }}" required>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Company name') }}</label>
        <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $billing['company_name'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Company TIN') }}</label>
        <input type="text" name="company_tin" class="form-control" value="{{ old('company_tin', $billing['company_tin'] ?? '') }}">
      </div>
    </div>
    <div class="col-md-12">
      <div class="form-group">
        <label class="control-label">{{ __('Company address') }}</label>
        <textarea name="company_address" class="form-control" rows="2">{{ old('company_address', $billing['company_address'] ?? '') }}</textarea>
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>
