@php
  $be = $settings->be ?? [];
  $selectedRoom = $beRoom ?? $hotel->rooms->first();
  $selectedPlan = $beRateplan ?? $hotel->ratePlans->first();
  $bePickerRoute = $beSettingsRoute ?? 'hotel.settings.index';
@endphp

@if($hotel->rooms->isNotEmpty())
  <form method="GET" action="{{ route($bePickerRoute) }}" class="form-inline mb-3" id="beRoomPickerForm">
    <input type="hidden" name="tab" value="be">
    @if($selectedPlan)
      <input type="hidden" name="be_rateplan_id" value="{{ $selectedPlan->id }}">
    @endif
    <label class="mr-2 small text-muted mb-0">{{ __('Room Amenities for') }}</label>
    <select class="form-control form-control-sm mr-3" name="be_room_id" onchange="this.form.submit()">
      @foreach($hotel->rooms as $room)
        <option value="{{ $room->id }}" {{ (int) $selectedRoom?->id === (int) $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
      @endforeach
    </select>
  </form>
@endif

@if($hotel->ratePlans->isNotEmpty())
  <form method="GET" action="{{ route($bePickerRoute) }}" class="form-inline mb-4" id="beRateplanPickerForm">
    <input type="hidden" name="tab" value="be">
    @if($selectedRoom)
      <input type="hidden" name="be_room_id" value="{{ $selectedRoom->id }}">
    @endif
    <label class="mr-2 small text-muted mb-0">{{ __('Rateplan Amenities for') }}</label>
    <select class="form-control form-control-sm" name="be_rateplan_id" onchange="this.form.submit()">
      @foreach($hotel->ratePlans as $plan)
        <option value="{{ $plan->id }}" {{ (int) $selectedPlan?->id === (int) $plan->id ? 'selected' : '' }}>{{ $plan->displayLabel() }}</option>
      @endforeach
    </select>
  </form>
@endif

<form action="{{ route('hotel.settings.update') }}" method="POST">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="be">
  @if(!empty($beFormRedirectTo))
    <input type="hidden" name="redirect_to" value="{{ $beFormRedirectTo }}">
  @endif

  <h4 class="settings-section-title">{{ __('Room Types') }}</h4>
  @foreach($hotel->rooms as $room)
    <div class="border rounded p-3 mb-3">
      <div class="row">
        <div class="col-md-4">
          <label class="control-label text-muted small mb-1">{{ __('ID') }}</label>
          <div class="font-weight-bold">{{ $room->name }}</div>
        </div>
        <div class="col-md-8">
          <label class="control-label text-muted small mb-1">{{ __('Description') }}</label>
          <input class="form-control form-control-sm" name="room_descriptions[{{ $room->id }}]" value="{{ old("room_descriptions.{$room->id}", $room->description) }}" placeholder="{{ __('Shown on booking page') }}">
        </div>
      </div>
    </div>
  @endforeach

  <div class="row mb-3">
    <div class="col-md-3">
      <label class="control-label">{{ __('Default Occupancy') }}</label>
      <input class="form-control" type="number" name="default_occupancy" value="{{ $be['default_occupancy'] ?? 2 }}">
    </div>
    <div class="col-md-9 pt-4">
      <label class="animated-checkbox mr-3"><input type="checkbox" name="add_children" value="1" {{ ($be['add_children'] ?? false) ? 'checked' : '' }}><span class="label-text">{{ __('Add Children') }}</span></label>
      <label class="animated-checkbox mr-3"><input type="checkbox" name="hide_unavailable_room" value="1" {{ ($be['hide_unavailable_room'] ?? false) ? 'checked' : '' }}><span class="label-text">{{ __('Hide Unavailable Room') }}</span></label>
      <label class="animated-checkbox"><input type="checkbox" name="show_arrival_departure_time" value="1" {{ ($be['show_arrival_departure_time'] ?? false) ? 'checked' : '' }}><span class="label-text">{{ __('Show Arrival Departure Time') }}</span></label>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Rateplans') }}</h4>
  <div class="table-responsive">
    <table class="table table-bordered settings-table">
      <thead>
        <tr>
          <th>{{ __('Rateplan') }}</th>
          <th>{{ __('Display Name') }}</th>
          <th>{{ __('BE Ratio') }}</th>
          <th>{{ __('Extra Adult') }}</th>
          <th>{{ __('Extra Child') }}</th>
          <th>{{ __('Policy') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($hotel->ratePlans as $plan)
          <tr>
            <td><code class="small">{{ $plan->displayLabel() }}</code></td>
            <td><input class="form-control form-control-sm" name="be_rateplans[{{ $plan->id }}][description]" value="{{ $plan->description }}" placeholder="{{ __('e.g. Rooms + Breakfast') }}"></td>
            <td><input class="form-control form-control-sm" type="number" step="0.01" name="be_rateplans[{{ $plan->id }}][be_ratio]" value="{{ $plan->be_ratio }}"></td>
            <td><input class="form-control form-control-sm" type="number" step="0.01" name="be_rateplans[{{ $plan->id }}][extra_adult]" value="{{ $plan->extra_adult }}"></td>
            <td><input class="form-control form-control-sm" type="number" step="0.01" name="be_rateplans[{{ $plan->id }}][extra_child]" value="{{ $plan->extra_child }}"></td>
            <td><input class="form-control form-control-sm" name="be_rateplans[{{ $plan->id }}][policy]" value="{{ $plan->policy }}"></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if($selectedRoom)
    <h4 class="settings-section-title">Room Amenities — {{ $selectedRoom->name }}</h4>
    <input type="hidden" name="room_amenities_room_id" value="{{ $selectedRoom->id }}">
    <p class="text-muted small">{{ __('Each room type can have a maximum of 9.') }}</p>
    <div class="amenity-grid mb-4">
      @foreach($amenities as $key => $amenity)
        <label>
          <input type="checkbox" name="room_amenities[]" value="{{ $key }}" {{ in_array($key, $selectedRoom->amenities ?? [], true) ? 'checked' : '' }}>
          <i class="{{ $amenity['icon'] }}"></i> {{ $amenity['label'] }}
        </label>
      @endforeach
    </div>
  @endif

  @if($selectedPlan)
    <h4 class="settings-section-title">Rateplan Amenities — {{ $selectedPlan->displayLabel() }}</h4>
    <input type="hidden" name="rateplan_amenities_plan_id" value="{{ $selectedPlan->id }}">
    <p class="text-muted small">{{ __('Each rateplan can have a maximum of 3. Tick') }} <strong>{{ __('Free breakfast') }}</strong> {{ __('here to show it on your booking page for this rate.') }}</p>
    <div class="amenity-grid mb-4">
      @foreach($amenities as $key => $amenity)
        <label>
          <input type="checkbox" name="rateplan_amenities[]" value="{{ $key }}" {{ in_array($key, $selectedPlan->amenities ?? [], true) ? 'checked' : '' }}>
          <i class="{{ $amenity['icon'] }}"></i> {{ $amenity['label'] }}
        </label>
      @endforeach
    </div>
  @endif

  <h4 class="settings-section-title">{{ __('Others') }}</h4>
  <div class="row">
    <div class="col-md-6"><div class="form-group"><label class="control-label">{{ __('Google Tag Manager Id') }}</label><input class="form-control" name="gtm_id" value="{{ $be['gtm_id'] ?? '' }}"></div></div>
    <div class="col-md-6"><div class="form-group"><label class="control-label">{{ __('Facebook Pixel Id') }}</label><input class="form-control" name="facebook_pixel_id" value="{{ $be['facebook_pixel_id'] ?? '' }}"></div></div>
    <div class="col-md-6"><div class="form-group"><label class="control-label">{{ __('Gtag') }}</label><input class="form-control" name="gtag" value="{{ $be['gtag'] ?? '' }}"></div></div>
    <div class="col-md-6"><div class="form-group"><label class="control-label">{{ __('GHA Conversion Tag') }}</label><input class="form-control" name="gha_conversion_tag" value="{{ $be['gha_conversion_tag'] ?? '' }}"></div></div>
    <div class="col-md-6">
      <label class="animated-checkbox d-block"><input type="checkbox" name="tripadvisor_connect" value="1" {{ ($be['tripadvisor_connect'] ?? false) ? 'checked' : '' }}><span class="label-text">{{ __('Tripadvisor Connect') }}</span></label>
      <div class="form-group"><label class="control-label">{{ __('Tripadvisor hotel Id') }}</label><input class="form-control" name="tripadvisor_hotel_id" value="{{ $be['tripadvisor_hotel_id'] ?? '' }}"></div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Cancellation Policies') }}</h4>
  <div class="row">
    <div class="col-md-3"><div class="form-group"><label class="control-label">{{ __('Checkin') }}</label><input class="form-control" name="checkin_time" value="{{ $be['checkin_time'] ?? '1PM' }}"></div></div>
    <div class="col-md-3"><div class="form-group"><label class="control-label">{{ __('Checkout') }}</label><input class="form-control" name="checkout_time" value="{{ $be['checkout_time'] ?? '11AM' }}"></div></div>
  </div>
  <div class="form-group"><label class="control-label">{{ __('Early / Late policy') }}</label><textarea class="form-control" rows="2" name="early_checkin_policy">{{ $be['early_checkin_policy'] ?? '' }}</textarea></div>
  <div class="form-group"><label class="control-label">{{ __('Cancellation policy') }}</label><textarea class="form-control" rows="3" name="cancellation_policy">{{ $be['cancellation_policy'] ?? '' }}</textarea></div>

  <h4 class="settings-section-title">{{ __('Email sender') }}</h4>
  <p class="text-muted mb-3">{{ __('Used on booking confirmations and other guest emails from this hotel.') }}</p>
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('From name') }}</label>
        <input class="form-control" name="mail_from_name" value="{{ old('mail_from_name', $be['mail_from_name'] ?? ($hotel->display_name ?: $hotel->name)) }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Reply-to email') }}</label>
        <input class="form-control" type="email" name="mail_reply_to" value="{{ old('mail_reply_to', $be['mail_reply_to'] ?? $hotel->email) }}">
      </div>
    </div>
  </div>

  <h4 class="settings-section-title">{{ __('Social links') }}</h4>
  <p class="text-muted mb-3">{{ __('Shown on the public booking website footer. Leave blank to hide or use hotel phone for WhatsApp.') }}</p>
  <div class="row">
    @foreach([
      'social_instagram' => 'Instagram URL',
      'social_whatsapp' => 'WhatsApp URL',
      'social_facebook' => 'Facebook URL',
      'social_twitter' => 'Twitter / X URL',
      'social_youtube' => 'YouTube URL',
      'social_linkedin' => 'LinkedIn URL',
    ] as $field => $label)
      <div class="col-md-6">
        <div class="form-group">
          <label class="control-label">{{ __($label) }}</label>
          <input class="form-control" type="url" name="{{ $field }}" value="{{ old($field, $be[$field] ?? '') }}" placeholder="https://">
        </div>
      </div>
    @endforeach
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('Footer location lines') }}</label>
    @php
      $footerLocations = old('footer_locations_text');
      if ($footerLocations === null) {
        $lines = $be['footer_locations'] ?? [];
        $footerLocations = is_array($lines) ? implode("\n", $lines) : (string) $lines;
      }
    @endphp
    <textarea class="form-control" rows="5" name="footer_locations_text" placeholder="{{ __('One location per line, e.g. Airport – 45 Mins') }}">{{ $footerLocations }}</textarea>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save BE Settings') }}</button>
  </div>
</form>
