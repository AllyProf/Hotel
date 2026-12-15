@php
  $selectedCaps = old('capabilities', $selectedCapabilities ?? []);
  $grouped = $capabilityGroups ?? [];
@endphp

<div class="form-group mt-4">
  <label class="control-label d-block mb-1">{{ __('Plan Capabilities (separation of power)') }}</label>
  <p class="text-muted small mb-3">
    {{ __('Modules turn product areas on. Capabilities decide how deep each area goes — Starter cannot use what Professional/Enterprise unlock.') }}
  </p>

  @foreach($grouped as $groupLabel => $items)
    <h5 class="mb-2 mt-3">{{ __($groupLabel) }}</h5>
    <div class="row mb-2">
      @foreach($items as $item)
        <div class="col-md-6 col-lg-4">
          <div class="animated-checkbox mb-2">
            <label>
              <input type="checkbox" name="capabilities[]" value="{{ $item['key'] }}" {{ in_array($item['key'], $selectedCaps, true) ? 'checked' : '' }}>
              <span class="label-text">{{ __($item['label']) }}</span>
            </label>
          </div>
        </div>
      @endforeach
    </div>
  @endforeach

  @error('capabilities')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  @error('capabilities.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
