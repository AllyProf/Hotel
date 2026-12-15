@extends('layouts.app')

@section('title', __('My Profile'))

@section('content')
  @php
    $user = $user ?? auth()->user();
  @endphp

  <div class="app-title">
    <div>
      <h1><i class="fa fa-user"></i> {{ __('My Profile') }}</h1>
      <p>{{ __('View and update your account details') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ __('Profile') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-4 mb-4">
      <div class="tile h-100">
        <div class="tile-body text-center py-4">
          <div class="profile-avatar-card mx-auto mb-3">
            @include('layouts.partials._user-avatar', [
              'avatarUser' => $user,
              'avatarClass' => 'profile-avatar-card__img',
              'avatarStyle' => 'width:96px;height:96px;font-size:1.6rem;',
            ])
          </div>

          <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="profile-avatar-form mb-3">
            @csrf
            @method('PUT')
            <input
              type="file"
              id="profile_avatar_input"
              name="avatar"
              accept="image/jpeg,image/png,image/webp,image/gif"
              class="d-none @error('avatar') is-invalid @enderror"
              onchange="this.form.submit()"
            >
            <label for="profile_avatar_input" class="btn btn-sm btn-outline-primary mb-0">
              <i class="fa fa-camera"></i> {{ $user->avatarUrl() ? __('Change photo') : __('Upload photo') }}
            </label>
            @error('avatar')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
          </form>

          @if($user->avatarUrl())
            <form method="POST" action="{{ route('profile.avatar.destroy') }}" class="mb-3">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-sm btn-link text-danger p-0">{{ __('Remove photo') }}</button>
            </form>
          @endif

          <p class="text-muted small mb-3">{{ __('JPG, PNG, WEBP or GIF · max 2MB') }}</p>

          <h4 class="mb-1">{{ $user->name }}</h4>
          <p class="text-muted mb-2">{{ $user->email }}</p>
          <span class="badge badge-secondary">{{ $user->sidebarDesignation() }}</span>

          <div class="text-left mt-4">
            @if($user->hotel)
              <p class="mb-2"><strong>{{ __('Hotel') }}:</strong> {{ $user->hotel->display_name ?: $user->hotel->name }}</p>
            @endif
            @if($user->hotelRole)
              <p class="mb-2"><strong>{{ __('Role') }}:</strong> {{ $user->hotelRole->name }}</p>
            @endif
            @if($user->department)
              <p class="mb-2"><strong>{{ __('Department') }}:</strong> {{ $user->department->name }}</p>
            @endif
            @if($user->branch)
              <p class="mb-2"><strong>{{ __('Branch') }}:</strong> {{ $user->branch->name }}</p>
            @endif
            @if($user->phone)
              <p class="mb-0"><strong>{{ __('Phone') }}:</strong> {{ trim(($user->phone_country_code ? $user->phone_country_code.' ' : '').$user->phone) }}</p>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-8 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Account details') }}</h3>
        <div class="tile-body">
          <form method="POST" action="{{ route('profile.update') }}" autocomplete="off">
            @csrf
            @method('PUT')

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label" for="profile_name">{{ __('Full name') }}</label>
                  <input id="profile_name" type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $user->name) }}" required>
                  @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="control-label" for="profile_email">{{ __('Email') }}</label>
                  <input id="profile_email" type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $user->email) }}" required autocomplete="username">
                  @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label class="control-label" for="profile_phone_code">{{ __('Country code') }}</label>
                  <input id="profile_phone_code" type="text" name="phone_country_code" class="form-control @error('phone_country_code') is-invalid @enderror"
                    value="{{ old('phone_country_code', $user->phone_country_code) }}" placeholder="+255" maxlength="8">
                  @error('phone_country_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
              <div class="col-md-8">
                <div class="form-group">
                  <label class="control-label" for="profile_phone">{{ __('Phone') }}</label>
                  <input id="profile_phone" type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                    value="{{ old('phone', $user->phone) }}" inputmode="tel" placeholder="{{ __('Local number') }}">
                  @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
            </div>

            <hr>
            <h5 class="mb-3">{{ __('Change password') }}</h5>
            <p class="text-muted small">{{ __('Leave password fields blank to keep your current password.') }}</p>

            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="control-label" for="profile_current_password">{{ __('Current password') }}</label>
                  <input id="profile_current_password" type="password" name="current_password"
                    class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                  @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label class="control-label" for="profile_password">{{ __('New password') }}</label>
                  <input id="profile_password" type="password" name="password"
                    class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                  @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label class="control-label" for="profile_password_confirmation">{{ __('Confirm password') }}</label>
                  <input id="profile_password_confirmation" type="password" name="password_confirmation"
                    class="form-control" autocomplete="new-password">
                </div>
              </div>
            </div>

            @if(!empty($isHotelUser))
              <hr>
              <h5 class="mb-3">{{ __('Security & notifications') }}</h5>
              @php $prefs = $user->notification_preferences ?? []; @endphp
              <div class="form-check mb-2">
                <label class="form-check-label">
                  <input type="checkbox" name="two_factor_enabled" value="1" @checked(old('two_factor_enabled', $user->two_factor_enabled))>
                  {{ __('Enable email two-factor sign-in for my account') }}
                </label>
              </div>
              <div class="form-check mb-2">
                <label class="form-check-label">
                  <input type="checkbox" name="notification_preferences[email_ops]" value="1" @checked(old('notification_preferences.email_ops', $prefs['email_ops'] ?? true))>
                  {{ __('Email me operations alerts') }}
                </label>
              </div>
              <div class="form-check mb-3">
                <label class="form-check-label">
                  <input type="checkbox" name="notification_preferences[email_security]" value="1" @checked(old('notification_preferences.email_security', $prefs['email_security'] ?? true))>
                  {{ __('Email me security alerts') }}
                </label>
              </div>
            @endif

            <div class="tile-footer">
              <button type="submit" class="btn btn-primary">
                <i class="fa fa-check-circle"></i> {{ __('Save profile') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
