@extends('layouts.app')

@section('title', __('Add Staff'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-plus"></i> {{ __('Add Staff') }}</h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.staff.index') }}">{{ __('Staff') }}</a></li>
      <li class="breadcrumb-item">{{ __('Create') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3 class="tile-title">{{ __('Staff Details') }}</h3>
        <div class="tile-body">
          <form action="{{ route('hotel.staff.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('hotel.staff.partials._form-fields')
            <div class="tile-footer">
              <button class="btn btn-primary" type="submit"><i class="fa fa-check-circle"></i> {{ __('Create Staff') }}</button>
              <a class="btn btn-secondary" href="{{ route('hotel.staff.index') }}">{{ __('Cancel') }}</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

@include('hotel.staff.partials._staff-form-scripts')
