@php
  $selected = old('permissions', isset($role) ? $role->permissionList() : []);
@endphp

{{-- Inline styles: @push('styles') from this partial runs after @stack('styles') in <head>. --}}
<style>
  .role-fields-row {
    display: flex;
    flex-wrap: wrap;
    margin-left: -8px;
    margin-right: -8px;
  }

  .role-fields-row > .role-field {
    flex: 1 1 180px;
    max-width: 100%;
    padding: 0 8px;
  }

  .role-perm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 14px;
    align-items: start;
  }

  @media (min-width: 1100px) {
    .role-perm-grid {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }

  .role-perm-card {
    margin: 0;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    background: #fff;
    overflow: hidden;
  }

  .role-perm-card__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
  }

  .role-perm-card__title {
    margin: 0;
    font-size: 13px;
    font-weight: 700;
    color: #111827;
  }

  .role-perm-card__body {
    max-height: 260px;
    overflow: auto;
    padding: 8px 10px;
  }

  .role-perm-item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 0;
    padding: 7px 4px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
  }

  .role-perm-item:last-child {
    border-bottom: 0;
  }

  .role-perm-item input {
    margin-top: 3px;
    flex: 0 0 auto;
  }

  .role-perm-item__text {
    min-width: 0;
    line-height: 1.25;
  }

  .role-perm-item__label {
    display: block;
    font-size: 13px;
    color: #1f2937;
  }

  .role-perm-item__key {
    display: block;
    margin-top: 2px;
    font-size: 11px;
    color: #9ca3af;
    word-break: break-all;
  }

  html[data-hotel-theme="dark"] .role-perm-card {
    background: #1b1f24;
    border-color: rgba(255, 255, 255, 0.12);
  }

  html[data-hotel-theme="dark"] .role-perm-card__head {
    background: rgba(255, 255, 255, 0.04);
    border-bottom-color: rgba(255, 255, 255, 0.1);
  }

  html[data-hotel-theme="dark"] .role-perm-card__title,
  html[data-hotel-theme="dark"] .role-perm-item__label {
    color: #eef1f4;
  }

  html[data-hotel-theme="dark"] .role-perm-item {
    border-bottom-color: rgba(255, 255, 255, 0.08);
  }

  html[data-hotel-theme="dark"] .role-perm-item__key {
    color: #8b949e;
  }
</style>

<div class="alert alert-light border">
  <strong>{{ __('How this works:') }}</strong>
  checked permissions decide both <em>{{ __('route access') }}</em> {{ __('and') }} <em>{{ __('sidebar modules') }}</em>.
  Staff without a permission will not see that module in the menu, and opening the URL returns 403.
</div>

<div class="role-fields-row mb-2">
  <div class="role-field">
    <div class="form-group">
      <label class="control-label">{{ __('Role name') }}</label>
      <input type="text" class="form-control @error('name') is-invalid @enderror" name="name"
        value="{{ old('name', $role->name ?? '') }}" required maxlength="120">
      @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="role-field">
    <div class="form-group">
      <label class="control-label">{{ __('Description') }}</label>
      <input type="text" class="form-control @error('description') is-invalid @enderror" name="description"
        value="{{ old('description', $role->description ?? '') }}" maxlength="500">
      @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
</div>

<div class="form-group mb-0">
  <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:8px;">
    <label class="control-label mb-0">{{ __('Permissions') }}</label>
    <div>
      <button type="button" class="btn btn-sm btn-outline-secondary js-perm-all" data-state="on">{{ __('Select all') }}</button>
      <button type="button" class="btn btn-sm btn-outline-secondary js-perm-all" data-state="off">{{ __('Clear all') }}</button>
    </div>
  </div>

  <div class="role-perm-grid">
    @foreach($permissionGroups as $group => $permissions)
      <div class="role-perm-card">
        <div class="role-perm-card__head">
          <h4 class="role-perm-card__title">{{ $group }}</h4>
          <button type="button" class="btn btn-sm btn-link p-0 js-perm-group" data-group="{{ \Illuminate\Support\Str::slug($group) }}">{{ __('Toggle') }}</button>
        </div>
        <div class="role-perm-card__body" data-perm-group="{{ \Illuminate\Support\Str::slug($group) }}">
          @foreach($permissions as $key => $label)
            <label class="role-perm-item">
              <input type="checkbox" class="js-perm-box" name="permissions[]" value="{{ $key }}"
                {{ in_array($key, $selected, true) ? 'checked' : '' }}>
              <span class="role-perm-item__text">
                <span class="role-perm-item__label">{{ $label }}</span>
                <span class="role-perm-item__key">{{ $key }}</span>
              </span>
            </label>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
  @error('permissions')<div class="text-danger mt-2">{{ $message }}</div>@enderror
</div>

@push('scripts')
<script>
(function () {
  function setBoxes(nodes, on) {
    nodes.forEach(function (box) { box.checked = on; });
  }

  document.querySelectorAll('.js-perm-all').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setBoxes(document.querySelectorAll('.js-perm-box'), btn.getAttribute('data-state') === 'on');
    });
  });

  document.querySelectorAll('.js-perm-group').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var group = btn.getAttribute('data-group');
      var boxes = Array.prototype.slice.call(document.querySelectorAll('[data-perm-group="' + group + '"] .js-perm-box'));
      var allOn = boxes.length > 0 && boxes.every(function (b) { return b.checked; });
      setBoxes(boxes, !allOn);
    });
  });
})();
</script>
@endpush
