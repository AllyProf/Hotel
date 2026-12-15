@extends('layouts.app')

@section('title', __('Add lead'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-plus"></i> {{ __('Add lead') }}</h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('admin.demo-leads.index') }}">{{ __('Demo Leads') }}</a></li>
      <li class="breadcrumb-item">{{ __('Add') }}</li>
    </ul>
  </div>
  <div class="tile">
    <div class="tile-body">
      <form method="POST" action="{{ route('admin.demo-leads.store') }}">
        @csrf
        @include('admin.demo-leads._form')
        <button type="submit" class="btn btn-primary">{{ __('Save lead') }}</button>
        <a href="{{ route('admin.demo-leads.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
      </form>
    </div>
  </div>
@endsection
