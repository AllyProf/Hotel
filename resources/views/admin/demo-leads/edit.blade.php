@extends('layouts.app')

@section('title', __('Edit lead'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-pencil"></i> {{ __('Edit lead') }}</h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('admin.demo-leads.index') }}">{{ __('Demo Leads') }}</a></li>
      <li class="breadcrumb-item">{{ __('Edit') }}</li>
    </ul>
  </div>
  <div class="tile">
    <div class="tile-body">
      <form method="POST" action="{{ route('admin.demo-leads.update', $lead) }}">
        @csrf
        @method('PUT')
        @include('admin.demo-leads._form', ['lead' => $lead])
        <button type="submit" class="btn btn-primary">{{ __('Update lead') }}</button>
        <a href="{{ route('admin.demo-leads.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
        @if($lead->status !== 'converted')
          <a href="{{ route('admin.hotels.create', ['lead_id' => $lead->id]) }}" class="btn btn-primary">{{ __('Convert to hotel') }}</a>
        @endif
      </form>
    </div>
  </div>
@endsection
