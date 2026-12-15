@extends('layouts.auth')

@section('title', __('Verification code'))

@section('content')
  <div class="hotel-auth__heading">
    <div class="hotel-auth__heading-row">
      <i class="fa fa-shield hotel-auth__heading-icon" aria-hidden="true"></i>
      <h1 class="hotel-auth__title">{{ __('Verify sign-in') }}</h1>
    </div>
  </div>
  <p class="hotel-auth__lead">{{ __('Enter the 6-digit code emailed to you. Codes expire in 10 minutes.') }}</p>

  <form class="hotel-auth__form" action="{{ route('two-factor.verify') }}" method="POST">
    @csrf

    @if(session('two_factor_dev_code'))
      <div class="alert alert-info hotel-auth__alert">
        {{ __('Local development (MAIL_MAILER=log): use code') }}
        <strong class="hotel-auth__code">{{ session('two_factor_dev_code') }}</strong>
      </div>
    @elseif(config('mail.default') === 'log')
      <div class="alert alert-warning hotel-auth__alert">
        {{ __('Mail is set to log. Check storage/logs/laravel.log for the verification code, or configure SMTP.') }}
      </div>
    @endif

    <div class="form-group">
      <label class="control-label" for="code">{{ __('Verification code') }}</label>
      <input id="code" class="form-control @error('code') is-invalid @enderror" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code">
      @error('code')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
    </div>

    <div class="form-group mb-0">
      <button class="btn btn-primary btn-block" type="submit">
        <i class="fa fa-check" aria-hidden="true"></i>
        {{ __('Verify and continue') }}
      </button>
    </div>
  </form>

  <div class="hotel-auth__footer">
    <form action="{{ route('two-factor.resend') }}" method="POST">
      @csrf
      <button type="submit" class="hotel-auth__text-btn">{{ __('Resend code') }}</button>
    </form>
    <span aria-hidden="true">·</span>
    <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
  </div>
@endsection
