@extends('layouts.app')
@section('title', __('CCTV & Devices'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-video-camera"></i> {{ __('CCTV & Devices') }}</h1></div></div>
@include('hotel.security.partials.flash')
<div class="row">
  <div class="col-lg-4 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('Register device') }}</h3><div class="tile-body">
      <form method="POST" action="{{ route('hotel.security.devices.store') }}">@csrf
        <div class="form-group"><label>{{ __('Name') }}</label><input name="name" class="form-control" required></div>
        <div class="form-group"><label>{{ __('Type') }}</label><select name="device_type" class="form-control">@foreach($deviceTypes as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="form-group"><label>{{ __('Integration') }}</label><select name="integration_mode" class="form-control">@foreach($modes as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="form-group"><label>{{ __('Location') }}</label><input name="location" class="form-control"></div>
        <div class="form-group"><label>{{ __('Serial') }}</label><input name="serial_number" class="form-control"></div>
        <button class="btn btn-primary" type="submit">{{ __('Register') }}</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-8 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('Devices') }}</h3><div class="tile-body p-0">
      <table class="table table-sm mb-0"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
      @foreach($devices as $device)
        <tr>
          <td>{{ $device->name }}</td><td>{{ $device->device_type }}</td><td>{{ $device->integration_mode }}</td><td>{{ $device->connection_status }}</td>
          <td><a href="{{ route('hotel.security.devices.show', $device) }}" class="btn btn-sm btn-link">{{ __('Open') }}</a></td>
        </tr>
      @endforeach
      </tbody></table>
    </div></div>
  </div>
</div>
@endsection