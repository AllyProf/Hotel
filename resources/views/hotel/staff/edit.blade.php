@extends('layouts.app')

@section('title', __('Edit Staff'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-edit"></i> {{ __('Edit Staff') }}</h1>
      <p>{{ $staff->name }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.staff.index') }}">{{ __('Staff') }}</a></li>
      <li class="breadcrumb-item">{{ __('Edit') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3 class="tile-title">{{ __('Staff Details') }}</h3>
        <div class="tile-body">
          <form action="{{ route('hotel.staff.update', $staff) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('hotel.staff.partials._form-fields', ['staff' => $staff, 'isEdit' => true])
            <div class="tile-footer">
              <button class="btn btn-primary" type="submit"><i class="fa fa-check-circle"></i> {{ __('Save Staff') }}</button>
              <a class="btn btn-secondary" href="{{ route('hotel.staff.index') }}">{{ __('Cancel') }}</a>
            </div>
          </form>
          @if($staff->account_status === \App\Models\User::STATUS_PENDING_ACTIVATION)
            <form action="{{ route('hotel.staff.invitation', $staff) }}" method="POST" class="mt-2">
              @csrf
              <button class="btn btn-outline-primary" type="submit">
                <i class="fa fa-envelope"></i> {{ __('Resend activation invitation') }}
              </button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection

@include('hotel.staff.partials._staff-form-scripts')
