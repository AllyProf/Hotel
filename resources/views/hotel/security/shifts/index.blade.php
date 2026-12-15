@extends('layouts.app')
@section('title', __('Guard shifts'))
@section('content')
<div class="app-title">
  <div>
    <h1><i class="fa fa-clock-o"></i> {{ __('Guard shifts & attendance') }}</h1>
    <p class="text-muted mb-0">{{ __('Security patrol duty — separate from PMS cashier / drawer shifts.') }}</p>
  </div>
</div>
@include('hotel.security.partials.flash')
@if($myShift)
  <div class="tile mb-3"><div class="tile-body">
    @if($myShift->status === 'scheduled')
      <form method="POST" action="{{ route('hotel.security.shifts.check-in', $myShift) }}">@csrf<button class="btn btn-success">{{ __('Check in') }}</button></form>
    @elseif($myShift->status === 'on_duty')
      <form method="POST" action="{{ route('hotel.security.shifts.check-out', $myShift) }}">@csrf<button class="btn btn-warning">{{ __('Check out') }}</button></form>
    @endif
  </div></div>
@endif
<div class="row">
  <div class="col-lg-4"><div class="tile"><h3 class="tile-title">{{ __('Schedule guard shift') }}</h3>
    <form method="POST" action="{{ route('hotel.security.shifts.store') }}">@csrf
      <select name="personnel_id" class="form-control mb-2">@foreach($activePersonnel as $p)<option value="{{ $p->id }}">{{ $p->user?->name }}</option>@endforeach</select>
      <input type="datetime-local" name="starts_at" class="form-control mb-2" required>
      <input type="datetime-local" name="ends_at" class="form-control mb-2" required>
      <button class="btn btn-primary">{{ __('Schedule') }}</button>
    </form>
  </div></div>
  <div class="col-lg-8"><div class="tile"><table class="table table-sm"><thead><tr><th>{{ __('Guard') }}</th><th>{{ __('Window') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
  @foreach($shifts as $s)
    <tr><td>{{ $s->personnel?->user?->name }}</td><td>{{ $s->starts_at }} — {{ $s->ends_at }}</td><td>{{ $s->status }}</td></tr>
  @endforeach
  </tbody></table></div></div>
</div>
@endsection