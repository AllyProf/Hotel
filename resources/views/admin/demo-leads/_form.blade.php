@php $lead = $lead ?? null; @endphp
<div class="row">
  <div class="col-md-6">
    <div class="form-group">
      <label>{{ __('Name') }}</label>
      <input type="text" name="name" class="form-control" value="{{ old('name', $lead->name ?? '') }}" required>
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label>{{ __('Email') }}</label>
      <input type="email" name="email" class="form-control" value="{{ old('email', $lead->email ?? '') }}" required>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Phone') }}</label>
      <input type="text" name="phone" class="form-control" value="{{ old('phone', $lead->phone ?? '') }}">
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Hotel name') }}</label>
      <input type="text" name="hotel_name" class="form-control" value="{{ old('hotel_name', $lead->hotel_name ?? '') }}">
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Source') }}</label>
      <input type="text" name="source" class="form-control" value="{{ old('source', $lead->source ?? '') }}" placeholder="{{ __('Web, referral, event…') }}">
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('City') }}</label>
      <input type="text" name="city" class="form-control" value="{{ old('city', $lead->city ?? '') }}">
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Country') }}</label>
      <input type="text" name="country" class="form-control" value="{{ old('country', $lead->country ?? '') }}">
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Status') }}</label>
      <select name="status" class="form-control" required>
        @foreach($statuses as $key => $label)
          <option value="{{ $key }}" @selected(old('status', $lead->status ?? 'new') === $key)>{{ __($label) }}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>{{ __('Next follow-up') }}</label>
      <input type="date" name="next_follow_up_at" class="form-control" value="{{ old('next_follow_up_at', isset($lead) && $lead->next_follow_up_at ? $lead->next_follow_up_at->format('Y-m-d') : '') }}">
    </div>
  </div>
  <div class="col-md-12">
    <div class="form-group">
      <label>{{ __('Notes') }}</label>
      <textarea name="notes" class="form-control" rows="4">{{ old('notes', $lead->notes ?? '') }}</textarea>
    </div>
  </div>
</div>
