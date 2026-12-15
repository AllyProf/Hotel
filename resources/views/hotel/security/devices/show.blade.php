@extends('layouts.app')
@section('title', $device->name)
@section('content')
<div class="app-title"><div><h1>{{ $device->name }}</h1><p>{{ $device->integration_mode }} · {{ $device->public_id }}</p></div></div>
@include('hotel.security.partials.flash')
<div class="row">
  <div class="col-lg-5 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('Integration') }}</h3><div class="tile-body">
      @if($device->integration_mode === 'webhook')
        <p>{{ __('Webhook URL') }}: <code>{{ $webhookUrl }}</code></p>
        <form method="POST" action="{{ route('hotel.security.devices.webhook-token', $device) }}">@csrf
          <button class="btn btn-warning btn-sm" type="submit">{{ __('Re-issue webhook token') }}</button>
        </form>
      @else
        <form method="POST" action="{{ route('hotel.security.devices.simulate', $device) }}">@csrf
          <div class="form-group"><label>{{ __('Event type') }}</label>
            <select name="event_type" class="form-control"><option value="device.heartbeat">heartbeat</option><option value="camera.motion">camera.motion</option><option value="camera.online">camera.online</option><option value="alarm.triggered">alarm.triggered</option></select>
          </div>
          <div class="form-group"><label>{{ __('Message') }}</label><input name="message" class="form-control"></div>
          <button class="btn btn-primary" type="submit">{{ __('Simulate event') }}</button>
        </form>
      @endif
    </div></div>
  </div>
  <div class="col-lg-7 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('Recent events') }}</h3><div class="tile-body"><table class="table table-sm"><tbody>
    @foreach($events as $event)
      <tr><td>{{ $event->occurred_at }}</td><td>{{ $event->event_type }}</td><td>{{ $event->message }}</td></tr>
    @endforeach
    </tbody></table></div></div>
  </div>
</div>
@endsection