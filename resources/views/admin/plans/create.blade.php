@extends('layouts.app')

@section('title', __('Create Plan'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-plus"></i> {{ __('Create Subscription Plan') }}</h1>
      <p>{{ __('Define pricing, limits, and enabled modules') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.plans.index') }}">{{ __('Plans') }}</a></li>
      <li class="breadcrumb-item"><a href="#">{{ __('Create') }}</a></li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3 class="tile-title">{{ __('Plan Details') }}</h3>
        <div class="tile-body">
          <form action="{{ route('admin.plans.store') }}" method="POST">
            @csrf
            @include('admin.plans.partials._form-fields', ['featureOptions' => $featureOptions])
            <div class="tile-footer">
              <button class="btn btn-primary" type="submit"><i class="fa fa-check-circle"></i> {{ __('Create Plan') }}</button>
              <a class="btn btn-secondary" href="{{ route('admin.plans.index') }}">{{ __('Cancel') }}</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection