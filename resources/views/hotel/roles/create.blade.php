@extends('layouts.app')

@section('title', __('Create Role'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-plus"></i> {{ __('Create Role') }}</h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.roles.index') }}">{{ __('Roles') }}</a></li>
      <li class="breadcrumb-item">{{ __('Create') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3 class="tile-title">{{ __('Role Details') }}</h3>
        <div class="tile-body">
          <form action="{{ route('hotel.roles.store') }}" method="POST">
            @csrf
            @include('hotel.roles.partials._form-fields')
            <div class="tile-footer">
              <button class="btn btn-primary" type="submit"><i class="fa fa-check-circle"></i> {{ __('Create Role') }}</button>
              <a class="btn btn-secondary" href="{{ route('hotel.roles.index') }}">{{ __('Cancel') }}</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
