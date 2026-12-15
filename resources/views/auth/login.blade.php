@extends('layouts.auth')

@section('title', __('Sign in'))

@section('content')
  <div class="hotel-auth__heading">
    <div class="hotel-auth__heading-row">
      <i class="fa fa-user hotel-auth__heading-icon" aria-hidden="true"></i>
      <h1 class="hotel-auth__title">{{ __('Sign in') }}</h1>
    </div>
  </div>

  <form class="hotel-auth__form js-auth-login-form" action="{{ route('login') }}" method="POST" data-loader-text="{{ __('Signing in...') }}">
    @csrf

    @if($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
      <div class="alert alert-danger hotel-auth__alert">{{ $errors->first() }}</div>
    @endif

    <div class="form-group">
      <label class="control-label" for="login_email">{{ __('Email') }}</label>
      <input
        id="login_email"
        class="form-control @error('email') is-invalid @enderror"
        type="email"
        name="email"
        value="{{ old('email') }}"
        placeholder="{{ __('Enter your email address') }}"
        autofocus
        required
        autocomplete="username"
      >
      @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
    </div>

    <div class="form-group">
      <label class="control-label" for="login_password">{{ __('Password') }}</label>
      <div class="login-password-wrap">
        <input
          id="login_password"
          class="form-control @error('password') is-invalid @enderror"
          type="password"
          name="password"
          placeholder="{{ __('Enter your password') }}"
          required
          autocomplete="current-password"
        >
        <button type="button" class="login-password-toggle" data-password-toggle aria-label="{{ __('Show password') }}" aria-controls="login_password" aria-pressed="false">
          <i class="fa fa-eye" aria-hidden="true"></i>
        </button>
      </div>
      @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
    </div>

    <div class="form-group hotel-auth__remember">
      <label class="hotel-auth__check">
        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
        <span>{{ __('Remember Me') }}</span>
      </label>
    </div>

    <div class="form-group mb-0">
      <button class="btn btn-primary btn-block js-auth-login-submit" type="submit">
        <i class="fa fa-sign-in" aria-hidden="true"></i>
        {{ __('Sign in') }}
      </button>
    </div>
  </form>

  <p class="hotel-auth__footer">
    <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
  </p>
@endsection

@push('scripts')
  <script>
    (function () {
      var toggle = document.querySelector('[data-password-toggle]');
      var input = document.getElementById('login_password');
      if (toggle && input) {
        toggle.addEventListener('click', function () {
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
          toggle.setAttribute('aria-label', show ? @json(__('Hide password')) : @json(__('Show password')));
          var icon = toggle.querySelector('i');
          if (icon) {
            icon.classList.toggle('fa-eye', !show);
            icon.classList.toggle('fa-eye-slash', show);
          }
        });
      }

      document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-auth-login-form')) {
          return;
        }
        var btn = form.querySelector('.js-auth-login-submit');
        if (btn) {
          btn.disabled = true;
          btn.innerHTML = '<i class="fa fa-spinner fa-spin fa-lg fa-fw"></i> ' + @json(__('Signing in…'));
        }
      });
    })();
  </script>
@endpush
