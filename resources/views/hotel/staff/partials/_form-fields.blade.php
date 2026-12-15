@php
  $isEdit = $isEdit ?? false;
  $member = $staff ?? null;
  $hrSettings = $hrSettings ?? [];
  $documentTypes = $documentTypes ?? [];
  $emailDatalistOptions = $emailDatalistOptions ?? [];
  $emailDomains = $emailDomains ?? [];
  $phoneCode = old('phone_country_code', $member->phone_country_code ?? ($hotel->phone_country_code ?? '+255'));
  $accountStatus = old('account_status', $member->account_status ?? \App\Models\User::STATUS_ACTIVE);
  $existingDocs = isset($member) ? $member->staffDocuments->keyBy('document_key') : collect();
  $attachmentErrorKeys = collect($documentTypes)->map(fn ($t) => 'staff_documents.'.$t['key'])->all();
  $openAttachments = (bool) old('include_attachments') || $errors->hasAny($attachmentErrorKeys);
@endphp

<div class="row">
  <div class="col-md-4">
    <div class="form-group">
      <label class="control-label">{{ __('First name') }}</label>
      <input type="text" class="form-control @error('first_name') is-invalid @enderror" name="first_name"
        value="{{ old('first_name', $member->first_name ?? $member->name ?? '') }}" required maxlength="120">
      @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label class="control-label">{{ __('Middle name') }}</label>
      <input type="text" class="form-control @error('middle_name') is-invalid @enderror" name="middle_name"
        value="{{ old('middle_name', $member->middle_name ?? '') }}" maxlength="120">
      @error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label class="control-label">{{ __('Last name') }}</label>
      <input type="text" class="form-control @error('last_name') is-invalid @enderror" name="last_name"
        value="{{ old('last_name', $member->last_name ?? '') }}" maxlength="120">
      @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Employee ID') }} <small class="text-muted">{{ __('(optional)') }}</small></label>
      <input type="text" class="form-control @error('employee_id') is-invalid @enderror" name="employee_id"
        value="{{ old('employee_id', $member->employee_id ?? '') }}" maxlength="64">
      @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Job title') }}</label>
      <input type="text" class="form-control @error('job_title') is-invalid @enderror" name="job_title"
        value="{{ old('job_title', $member->job_title ?? '') }}" maxlength="160">
      @error('job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Gender') }}</label>
      <select class="form-control @error('gender') is-invalid @enderror" name="gender">
        <option value="">{{ __('Prefer not to say') }}</option>
        @foreach(['female' => __('Female'), 'male' => __('Male'), 'other' => __('Other'), 'prefer_not_to_say' => __('Prefer not to say')] as $value => $label)
          <option value="{{ $value }}" @selected(old('gender', $member->gender ?? '') === $value)>{{ $label }}</option>
        @endforeach
      </select>
      @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Profile photo') }}</label>
      @if(! empty($member?->avatarUrl()))
        <div class="mb-2"><img src="{{ $member->avatarUrl() }}" alt="{{ __('Current profile photo') }}" style="width:56px;height:56px;border-radius:50%;object-fit:cover;"></div>
      @endif
      <input type="file" class="form-control-file @error('avatar') is-invalid @enderror" name="avatar" accept="image/jpeg,image/png,image/webp">
      <small class="form-text text-muted">{{ __('JPG, PNG, or WebP; maximum 2 MB.') }}</small>
      @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group staff-email-autocomplete">
      <label class="control-label">{{ __('Email') }}</label>
      <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="staff_email"
        value="{{ old('email', $member->email ?? '') }}" autocomplete="off" spellcheck="false" required
        aria-autocomplete="list" aria-controls="staff_email_suggestions" aria-expanded="false">
      <ul class="staff-email-suggestions-list" id="staff_email_suggestions" role="listbox" hidden></ul>
      @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Phone') }}</label>
      <div class="staff-phone-group">
        <select id="staff_phone_code" class="form-control" aria-label="{{ __('Country calling code') }}"></select>
        <input type="hidden" name="phone_country_code" id="staff_phone_country_code" value="{{ $phoneCode }}">
        <input type="text" class="form-control @error('phone') is-invalid @enderror" name="phone" id="staff_phone"
          value="{{ old('phone', $member->phone ?? '') }}" inputmode="tel" placeholder="{{ __('Local number') }}">
      </div>
      @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      @error('phone_country_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">
        {{ __('Department') }}
        @if($isHotelAdmin ?? true)<small class="text-muted">{{ __('(optional)') }}</small>@endif
      </label>
      <select class="form-control @error('hotel_department_id') is-invalid @enderror" name="hotel_department_id">
        <option value="">{{ __('— Not assigned —') }}</option>
        @foreach($departments ?? [] as $department)
          <option value="{{ $department->id }}" {{ (string) old('hotel_department_id', $member->hotel_department_id ?? '') === (string) $department->id ? 'selected' : '' }}>
            {{ $department->name }}
          </option>
        @endforeach
      </select>
      @error('hotel_department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Role') }}</label>
      <select class="form-control @error('hotel_role_id') is-invalid @enderror" name="hotel_role_id" required>
        <option value="">{{ __('Select role') }}</option>
        @foreach($roles as $role)
          <option value="{{ $role->id }}" {{ (string) old('hotel_role_id', $member->hotel_role_id ?? '') === (string) $role->id ? 'selected' : '' }}>
            {{ $role->name }}
          </option>
        @endforeach
      </select>
      @error('hotel_role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>

  @if($branches->isNotEmpty())
    <div class="col-md-6">
      <div class="form-group">
        <label class="control-label">{{ __('Branch') }} <small class="text-muted">{{ __('(optional)') }}</small></label>
        <select class="form-control @error('branch_id') is-invalid @enderror" name="branch_id">
          <option value="">{{ __('All / headquarters') }}</option>
          @foreach($branches as $branch)
            <option value="{{ $branch->id }}" {{ (string) old('branch_id', $member->branch_id ?? '') === (string) $branch->id ? 'selected' : '' }}>
              {{ $branch->name }}
            </option>
          @endforeach
        </select>
        @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
    </div>
  @endif

  <div class="col-md-6">
    <div class="form-group">
      <label class="control-label">{{ __('Account status') }}</label>
      <select class="form-control @error('account_status') is-invalid @enderror" name="account_status" id="staff_account_status" required>
        @foreach($accountStatuses as $value => $label)
          @if($value !== \App\Models\User::STATUS_PENDING_ACTIVATION || $isEdit)
            <option value="{{ $value }}" @selected($accountStatus === $value)>{{ $label }}</option>
          @endif
        @endforeach
      </select>
      @error('account_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>

  @unless($isEdit)
    <div class="col-md-12">
      <div class="form-group">
        <label class="mb-0">
          <input type="checkbox" name="send_invitation" id="staff_send_invitation" value="1" {{ old('send_invitation') ? 'checked' : '' }}>
          {{ __('Send an email invitation so this staff member can set a password and activate the account.') }}
        </label>
      </div>
    </div>
  @endunless

  <div class="col-md-12" id="staff_password_fields">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label class="control-label d-flex justify-content-between align-items-center">
            <span>{{ $isEdit ? 'New password' : 'Password' }}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="staff_password_generate" title="{{ __('Generate secure password') }}">
              <i class="fa fa-magic"></i> {{ __('Generate') }}
            </button>
          </label>
          <div class="staff-password-wrap input-group">
            <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="staff_password"
              {{ $isEdit || old('send_invitation') ? '' : 'required' }} autocomplete="new-password"
              data-min-length="{{ (int) ($hrSettings['min_password_length'] ?? 8) }}"
              data-require-strong="{{ ! empty($hrSettings['require_strong_password']) ? '1' : '0' }}">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="staff_password_toggle" aria-label="{{ __('Show password') }}">
                <i class="fa fa-eye" id="staff_password_toggle_icon"></i>
              </button>
            </div>
          </div>
          <div class="staff-password-strength mt-2" id="staff_password_strength" aria-hidden="true">
            <div class="staff-password-strength__bar"><span></span><span></span><span></span><span></span></div>
            <small class="staff-password-strength__label text-muted" id="staff_password_strength_label"></small>
          </div>
          @if($isEdit)
            <small class="text-muted">{{ __('Leave blank to keep current password.') }}</small>
          @endif
          @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="col-md-6">
        <div class="form-group">
          <label class="control-label">{{ __('Confirm password') }}</label>
          <div class="staff-password-wrap input-group">
            <input type="password" class="form-control" name="password_confirmation" id="staff_password_confirm"
              {{ $isEdit || old('send_invitation') ? '' : 'required' }} autocomplete="new-password">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="staff_password_confirm_toggle" aria-label="{{ __('Show confirm password') }}">
                <i class="fa fa-eye"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  @if(count($documentTypes) > 0)
    <div class="col-md-12">
      <div class="staff-attachments-toggle mt-3 mb-2">
        <label class="animated-checkbox mb-0">
          <input type="checkbox" id="staff_attachments_open" name="include_attachments" value="1"
            {{ $openAttachments ? 'checked' : '' }}>
          <span class="label-text" style="font-weight:700;font-size:16px;">
            <i class="fa fa-paperclip"></i> {{ __('Attachments &amp; documents') }}
          </span>
        </label>
        <p class="text-muted small mb-0 mt-2">
          Check to upload files. Types are configured in
          <a href="{{ route('hotel.settings.index', ['tab' => 'hr']) }}">{{ __('Settings → HR &amp; Staff') }}</a>.
        </p>
      </div>
      <div id="staff_attachments_panel" class="staff-attachments-panel" @if(! $openAttachments) hidden @endif>
        <div class="row pt-2">
          @foreach($documentTypes as $docType)
            @php
              $docKey = $docType['key'];
              $existing = $existingDocs->get($docKey);
            @endphp
            <div class="col-md-6 col-lg-4">
              <div class="form-group staff-doc-form-group">
                <label class="control-label d-flex align-items-center flex-wrap" style="gap:6px;">
                  <span>{{ $docType['label'] }}</span>
                  @if($docType['required'] && ! $existing)
                    <span class="badge badge-danger">{{ __('Required') }}</span>
                  @elseif($existing)
                    <span class="badge badge-success">{{ __('Uploaded') }}</span>
                  @else
                    <span class="badge badge-secondary">{{ __('Optional') }}</span>
                  @endif
                </label>
                @include('hotel.staff.partials._staff-document-upload', [
                  'docKey' => $docKey,
                  'docLabel' => $docType['label'],
                  'required' => $docType['required'] && ! $existing,
                  'existing' => $existing,
                ])
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  @endif

</div>
