@extends('layouts.app')

@section('title', __('New ticket'))

@section('content')
  <div class="app-title">
    <div><h1><i class="fa fa-plus"></i> {{ __('New ticket') }}</h1></div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('admin.support-tickets.index') }}">{{ __('Support Tickets') }}</a></li>
      <li class="breadcrumb-item">{{ __('New') }}</li>
    </ul>
  </div>
  <div class="tile">
    <div class="tile-body">
      <form method="POST" action="{{ route('admin.support-tickets.store') }}">
        @csrf
        <div class="row">
          <div class="col-md-8">
            <div class="form-group">
              <label>{{ __('Subject') }}</label>
              <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>{{ __('Priority') }}</label>
              <select name="priority" class="form-control">
                @foreach($priorities as $k => $label)
                  <option value="{{ $k }}" @selected(old('priority','normal')===$k)>{{ __($label) }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>{{ __('Hotel') }}</label>
              <select name="hotel_id" class="form-control">
                <option value="">{{ __('None / general') }}</option>
                @foreach($hotels as $hotel)
                  <option value="{{ $hotel->id }}" @selected((string) old('hotel_id') === (string) $hotel->id)>{{ $hotel->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>{{ __('Assign to') }}</label>
              <select name="assigned_to" class="form-control">
                <option value="">{{ __('Unassigned') }}</option>
                @foreach($owners as $owner)
                  <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>{{ __('Requester name') }}</label>
              <input type="text" name="requester_name" class="form-control" value="{{ old('requester_name') }}">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>{{ __('Requester email') }}</label>
              <input type="email" name="requester_email" class="form-control" value="{{ old('requester_email') }}">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>{{ __('Details') }}</label>
              <textarea name="body" class="form-control" rows="6" required>{{ old('body') }}</textarea>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">{{ __('Create ticket') }}</button>
        <a href="{{ route('admin.support-tickets.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
      </form>
    </div>
  </div>
@endsection
