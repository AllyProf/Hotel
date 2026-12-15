<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="branding">
  @php
    $sidebarLogoScale = min(3, max(1, (float) old('sidebar_logo_scale', $branding['sidebar_logo_scale'] ?? 1.5)));
    $sidebarLogoScaleValue = number_format($sidebarLogoScale, 1, '.', '');
    $platformSidebarLogoUrl = !empty($branding['logo_path']) ? asset('storage/'.$branding['logo_path']) : null;
  @endphp

  <h4 class="settings-section-title">{{ __('Branding') }}</h4>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Brand colour') }}</label>
        <div class="d-flex align-items-center" style="gap:10px;">
          <input type="color" name="brand_color" class="form-control" style="max-width:70px;padding:2px;" value="{{ old('brand_color', $branding['brand_color'] ?? '#940000') }}">
          <input type="text" class="form-control" value="{{ old('brand_color', $branding['brand_color'] ?? '#940000') }}" readonly>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Brand colour (dark)') }}</label>
        <div class="d-flex align-items-center" style="gap:10px;">
          <input type="color" name="brand_color_dark" class="form-control" style="max-width:70px;padding:2px;" value="{{ old('brand_color_dark', $branding['brand_color_dark'] ?? '#7a0000') }}">
          <input type="text" class="form-control" value="{{ old('brand_color_dark', $branding['brand_color_dark'] ?? '#7a0000') }}" readonly>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Preview') }}</label>
        <div class="brand-preview" style="background: {{ $branding['brand_color'] ?? '#940000' }};"></div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Logo') }}</label>
        @if($platformSidebarLogoUrl)
          <div class="mb-2"><img src="{{ $platformSidebarLogoUrl }}" alt="" style="max-height:48px;"></div>
          <label class="d-block"><input type="checkbox" name="remove_logo" value="1"> {{ __('Remove logo') }}</label>
        @endif
        <input id="platform-brand-logo" type="file" name="logo" class="form-control-file" accept="image/*">
        <div class="form-group mt-3">
          <label class="control-label" for="platform-sidebar-logo-scale">{{ __('Sidebar logo size') }}</label>
          <div class="d-flex align-items-center" style="gap:12px;">
            <input id="platform-sidebar-logo-scale" class="custom-range" style="max-width:280px;" type="range" name="sidebar_logo_scale" min="1" max="3" step="0.1" value="{{ $sidebarLogoScaleValue }}">
            <output id="platform-sidebar-logo-scale-value" for="platform-sidebar-logo-scale">{{ $sidebarLogoScaleValue }}x</output>
          </div>
          <small class="text-muted d-block mb-2">{{ __('Preview the logo at sidebar size. Save settings to apply it.') }}</small>
          <div id="platform-sidebar-logo-preview" style="width:230px;max-width:100%;height:50px;overflow:hidden;border:1px dashed rgba(0,0,0,.2);display:flex;align-items:center;justify-content:center;--sidebar-logo-scale:{{ $sidebarLogoScaleValue }};">
            <img id="platform-sidebar-logo-preview-image" alt="{{ __('Sidebar logo preview') }}" class="{{ $platformSidebarLogoUrl ? '' : 'd-none' }}" @if($platformSidebarLogoUrl) src="{{ $platformSidebarLogoUrl }}" @endif style="display:block;width:100%;height:100%;object-fit:contain;transform:scale(var(--sidebar-logo-scale));">
            <span id="platform-sidebar-logo-preview-empty" class="text-muted small {{ $platformSidebarLogoUrl ? 'd-none' : '' }}">{{ __('Upload a logo to preview') }}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Favicon') }}</label>
        @if(!empty($branding['favicon_path']))
          <div class="mb-2"><img src="{{ asset('storage/'.$branding['favicon_path']) }}" alt="" style="max-height:32px;"></div>
          <label class="d-block"><input type="checkbox" name="remove_favicon" value="1"> {{ __('Remove favicon') }}</label>
        @endif
        <input type="file" name="favicon" class="form-control-file" accept="image/*">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Login background') }}</label>
        @if(!empty($branding['login_background_path']))
          <div class="mb-2"><img src="{{ asset('storage/'.$branding['login_background_path']) }}" alt="" style="max-height:64px;"></div>
          <label class="d-block"><input type="checkbox" name="remove_login_background" value="1"> {{ __('Remove background') }}</label>
        @endif
        <input type="file" name="login_background" class="form-control-file" accept="image/*">
      </div>
    </div>
  </div>

  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var scaleInput = document.getElementById('platform-sidebar-logo-scale');
      var scaleValue = document.getElementById('platform-sidebar-logo-scale-value');
      var preview = document.getElementById('platform-sidebar-logo-preview');
      var logoInput = document.getElementById('platform-brand-logo');
      var previewImage = document.getElementById('platform-sidebar-logo-preview-image');
      var previewEmpty = document.getElementById('platform-sidebar-logo-preview-empty');

      if (!scaleInput || !scaleValue || !preview) {
        return;
      }

      scaleInput.addEventListener('input', function () {
        scaleValue.textContent = Number(scaleInput.value).toFixed(1) + 'x';
        preview.style.setProperty('--sidebar-logo-scale', scaleInput.value);
      });

      if (logoInput && previewImage && previewEmpty) {
        var previewUrl = null;
        logoInput.addEventListener('change', function () {
          var file = logoInput.files && logoInput.files[0];
          if (!file) {
            return;
          }

          if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
          }
          previewUrl = URL.createObjectURL(file);
          previewImage.src = previewUrl;
          previewImage.classList.remove('d-none');
          previewEmpty.classList.add('d-none');
        });
      }
    });
  </script>
@endpush
