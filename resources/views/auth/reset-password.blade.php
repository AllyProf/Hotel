@extends('layouts.auth')

@section('title', __('Set new password'))

@section('content')
  <div class="hotel-auth__heading">
    <div class="hotel-auth__heading-row">
      <i class="fa fa-lock hotel-auth__heading-icon" aria-hidden="true"></i>
      <h1 class="hotel-auth__title">{{ __('Set new password') }}</h1>
    </div>
  </div>
  <p class="hotel-auth__lead">{{ __('Choose a strong password for your account.') }}</p>

  <form class="hotel-auth__form" action="{{ route('password.update') }}" method="POST">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
      <label class="control-label" for="email">{{ __('Email') }}</label>
      <input id="email" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
      @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
      <label class="control-label" for="password">{{ __('New password') }}</label>
      <input id="password" class="form-control @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password">
      @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
      <small class="hotel-auth__hint">{{ __('At least 8 characters, with mixed case and a number.') }}</small>
    </div>
    <div class="form-group">
      <label class="control-label" for="password_confirmation">{{ __('Confirm password') }}</label>
      <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>

    <div class="form-group mb-0">
      <button class="btn btn-primary btn-block" type="submit">
        <i class="fa fa-check" aria-hidden="true"></i>
        {{ __('Update password') }}
      </button>
    </div>
  </form>
@endsection
