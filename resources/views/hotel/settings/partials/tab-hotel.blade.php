<form action="{{ route('hotel.settings.update') }}" method="POST" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="hotel">
  @php
    $sidebarLogoScale = min(3, max(1, (float) old('sidebar_logo_scale', $hotel->sidebar_logo_scale ?? 1.5)));
    $sidebarLogoScaleValue = number_format($sidebarLogoScale, 1, '.', '');
  @endphp

  <h4 class="settings-section-title">{{ __('Hotel Details') }}</h4>
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Name') }}</label>
        <input class="form-control" type="text" name="name" value="{{ old('name', $hotel->name) }}" required>
        <small class="text-muted">{{ __('Display name of the hotel') }}</small>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Display Name') }}</label>
        <input class="form-control" type="text" name="display_name" value="{{ old('display_name', $hotel->display_name ?? $hotel->name) }}">
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Legal name') }}</label>
        <input class="form-control" type="text" name="legal_name" value="{{ old('legal_name', $hotel->legal_name) }}" placeholder="{{ __('Registered company / trading name') }}">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('TIN') }}</label>
        <input class="form-control" type="text" name="tin" value="{{ old('tin', $hotel->tin) }}">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Star rating') }}</label>
        <select class="form-control" name="star_rating">
          <option value="">{{ __('Not set') }}</option>
          @foreach(range(1, 5) as $stars)
            <option value="{{ $stars }}" {{ (string) old('star_rating', $hotel->star_rating) === (string) $stars ? 'selected' : '' }}>{{ $stars }}★</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Property type') }}</label>
        @php $propertyType = old('property_type', $hotel->property_type); @endphp
        <select class="form-control" name="property_type">
          <option value="">{{ __('Select type') }}</option>
          @foreach(['hotel' => 'Hotel', 'resort' => 'Resort', 'boutique' => 'Boutique', 'guesthouse' => 'Guesthouse', 'apartment' => 'Apartment', 'lodge' => 'Lodge'] as $value => $label)
            <option value="{{ $value }}" {{ $propertyType === $value ? 'selected' : '' }}>{{ __($label) }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="col-md-8">
      <div class="form-group">
        <label class="control-label">{{ __('Logo') }}</label>
        <div class="d-flex align-items-center flex-wrap" style="gap:12px;">
          @if($hotel->logoUrl())
            <img src="{{ $hotel->logoUrl() }}" alt="{{ __('Hotel logo') }}" style="height:48px;max-width:160px;object-fit:contain;border:1px solid rgba(0,0,0,.08);padding:4px;background:#fff;">
          @endif
          <input class="form-control" style="max-width:280px;" type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif">
          @if($hotel->logoUrl())
            <label class="animated-checkbox mb-0">
              <input type="checkbox" name="remove_logo" value="1">
              <span class="label-text">{{ __('Remove logo') }}</span>
            </label>
          @endif
        </div>
        <small class="text-muted">{{ __('JPG, PNG, WEBP or GIF · max 2MB') }}</small>
        <div class="form-group mt-3">
          <label class="control-label" for="sidebar-logo-scale">{{ __('Sidebar logo size') }}</label>
          <div class="d-flex align-items-center" style="gap:12px;">
            <input id="sidebar-logo-scale" class="custom-range" style="max-width:280px;" type="range" name="sidebar_logo_scale" min="1" max="3" step="0.1" value="{{ $sidebarLogoScaleValue }}">
            <output id="sidebar-logo-scale-value" for="sidebar-logo-scale">{{ $sidebarLogoScaleValue }}x</output>
          </div>
          <small class="text-muted d-block mb-2">{{ __('Preview the logo at sidebar size. Save settings to apply it.') }}</small>
          <div id="sidebar-logo-size-preview" style="width:230px;max-width:100%;height:50px;overflow:hidden;border:1px dashed rgba(0,0,0,.2);display:flex;align-items:center;justify-content:center;--sidebar-logo-scale:{{ $sidebarLogoScaleValue }};">
            @if($hotel->logoUrl())
              <img src="{{ $hotel->logoUrl() }}" alt="{{ __('Sidebar logo preview') }}" style="display:block;width:100%;height:100%;object-fit:contain;transform:scale(var(--sidebar-logo-scale));">
            @else
              <span class="text-muted small">{{ __('Upload a logo to preview') }}</span>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Country') }}</label>
        <input class="form-control" type="text" name="country" value="{{ old('country', $hotel->country) }}" placeholder="{{ __('Tanzania, United Republic of') }}">
        <input type="hidden" name="country_code" value="{{ old('country_code', $hotel->country_code ?? 'TZ') }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('State') }}</label>
        <input class="form-control" type="text" name="state" value="{{ old('state', $hotel->state) }}">
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-8">
      <div class="form-group">
        <label class="control-label">{{ __('Address') }}</label>
        <input class="form-control" type="text" name="address" value="{{ old('address', $hotel->address) }}">
      </div>
    </div>
    <div class="col-md-2">
      <div class="form-group">
        <label class="control-label">{{ __('Pin Code') }}</label>
        <input class="form-control" type="text" name="pin_code" value="{{ old('pin_code', $hotel->pin_code) }}">
      </div>
    </div>
    <div class="col-md-2">
      <div class="form-group">
        <label class="control-label">{{ __('City') }}</label>
        <input class="form-control" type="text" name="city" value="{{ old('city', $hotel->city) }}">
      </div>
    </div>
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('Google Maps location') }}</label>
    <input class="form-control" type="url" name="google_maps_url" value="{{ old('google_maps_url', $hotel->google_maps_url) }}" placeholder="{{ __('https://maps.google.com/...') }}">
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Default currency') }}</label>
        @include('partials._currency-select', [
          'name' => 'currency',
          'selected' => old('currency', $hotel->currency ?? 'USD'),
        ])
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Timezone') }}</label>
        <select class="form-control" name="timezone">
          @foreach(['Africa/Dar_es_Salaam', 'Africa/Nairobi', 'Asia/Kolkata', 'UTC'] as $tz)
            <option value="{{ $tz }}" {{ old('timezone', $hotel->timezone ?? 'Africa/Dar_es_Salaam') === $tz ? 'selected' : '' }}>{{ $tz }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="col-md-2">
      <div class="form-group">
        <label class="control-label">{{ __('Latitude') }}</label>
        <input class="form-control" type="text" name="latitude" value="{{ old('latitude', $hotel->latitude) }}">
      </div>
    </div>
    <div class="col-md-2">
      <div class="form-group">
        <label class="control-label">{{ __('Longitude') }}</label>
        <input class="form-control" type="text" name="longitude" value="{{ old('longitude', $hotel->longitude) }}">
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Phone') }}</label>
        <input class="form-control" type="text" name="phone" value="{{ old('phone', $hotel->phone) }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Email') }}</label>
        <input class="form-control" type="email" name="email" value="{{ old('email', $hotel->email) }}">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Website') }}</label>
        <input class="form-control" type="url" name="website" value="{{ old('website', $hotel->website) }}">
      </div>
    </div>
  </div>

  <div class="form-group">
    <label class="control-label">{{ __('Google Review Link') }}</label>
    <input class="form-control" type="url" name="google_review_link" value="{{ old('google_review_link', $hotel->google_review_link) }}">
  </div>

  <h4 class="settings-section-title">{{ __('Bank Details') }}</h4>
  <div class="row">
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Bank Name') }}</label>
        <input class="form-control" type="text" name="bank_name" value="{{ old('bank_name', $hotel->bank_name) }}">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Account Name') }}</label>
        <input class="form-control" type="text" name="bank_account_name" value="{{ old('bank_account_name', $hotel->bank_account_name) }}">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('Account No.') }}</label>
        <input class="form-control" type="text" name="bank_account_no" value="{{ old('bank_account_no', $hotel->bank_account_no) }}">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-group">
        <label class="control-label">{{ __('IFSC Code') }}</label>
        <input class="form-control" type="text" name="bank_ifsc" value="{{ old('bank_ifsc', $hotel->bank_ifsc) }}">
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save Hotel Details') }}</button>
  </div>
</form>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var scaleInput = document.getElementById('sidebar-logo-scale');
      var scaleValue = document.getElementById('sidebar-logo-scale-value');
      var preview = document.getElementById('sidebar-logo-size-preview');
      if (!scaleInput || !scaleValue || !preview) {
        return;
      }

      var updateLogoPreview = function () {
        var scale = Number(scaleInput.value).toFixed(1);
        scaleValue.textContent = scale + 'x';
        preview.style.setProperty('--sidebar-logo-scale', scale);
      };

      scaleInput.addEventListener('input', updateLogoPreview);
      updateLogoPreview();
    });
  </script>
@endpush

@include('partials._select2-init')
