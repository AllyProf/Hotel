@extends('layouts.app')

@section('title', __('Edit Role'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-edit"></i> {{ __('Edit Role') }}</h1>
      <p>{{ $role->name }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.roles.index') }}">{{ __('Roles') }}</a></li>
      <li class="breadcrumb-item">{{ __('Edit') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3 class="tile-title">{{ __('Role Details') }}</h3>
        <div class="tile-body">
          <form action="{{ route('hotel.roles.update', $role) }}" method="POST">
            @csrf
            @method('PUT')
            @include('hotel.roles.partials._form-fields')
            <div class="tile-footer d-flex flex-wrap align-items-center" style="gap:8px;">
              <button class="btn btn-primary" type="submit"><i class="fa fa-check-circle"></i> {{ __('Save Role') }}</button>
              <a class="btn btn-secondary" href="{{ route('hotel.roles.index') }}">{{ __('Cancel') }}</a>
              @if($role->is_system)
                <button form="role-reset-form" class="btn btn-outline-warning ml-auto" type="submit"
                  onclick="return confirm('Reset {{ $role->name }} permissions to system defaults?');">
                  <i class="fa fa-refresh"></i> {{ __('Reset to defaults') }}
                </button>
              @endif
            </div>
          </form>
          @if($role->is_system)
            <form id="role-reset-form" action="{{ route('hotel.roles.reset', $role) }}" method="POST" class="d-none">
              @csrf
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
