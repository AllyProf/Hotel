@extends('layouts.auth')

@section('title', __('Forgot password'))

@section('content')
  <div class="hotel-auth__heading">
    <div class="hotel-auth__heading-row">
      <i class="fa fa-envelope hotel-auth__heading-icon" aria-hidden="true"></i>
      <h1 class="hotel-auth__title">{{ __('Reset password') }}</h1>
    </div>
  </div>
  <p class="hotel-auth__lead">{{ __('Enter your account email and we will send a reset link.') }}</p>

  <form class="hotel-auth__form" action="{{ route('password.email') }}" method="POST">
    @csrf

    <div class="form-group">
      <label class="control-label" for="email">{{ __('Email') }}</label>
      <input
        id="email"
        class="form-control @error('email') is-invalid @enderror"
        type="email"
        name="email"
        value="{{ old('email') }}"
        placeholder="{{ __('Enter your email address') }}"
        required
        autofocus
        autocomplete="username"
      >
      @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
    </div>

    <div class="form-group mb-0">
      <button class="btn btn-primary btn-block" type="submit">
        <i class="fa fa-paper-plane" aria-hidden="true"></i>
        {{ __('Email reset link') }}
      </button>
    </div>
  </form>

  <p class="hotel-auth__footer">
    <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
  </p>
@endsection
