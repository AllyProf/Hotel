@extends('layouts.app')
@section('title', __('Incidents'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-exclamation-triangle"></i> {{ __('Security Incidents') }}</h1></div></div>
@include('hotel.security.partials.flash')
<div class="row">
  <div class="col-lg-4">
    <div class="tile"><div class="tile-body">
      <form method="POST" action="{{ route('hotel.security.incidents.store') }}">@csrf
        <input name="title" class="form-control mb-2" placeholder="{{ __('Title') }}" required>
        <select name="incident_type" class="form-control mb-2"><option value="disturbance">disturbance</option><option value="theft">theft</option><option value="medical">medical</option></select>
        <select name="severity" class="form-control mb-2"><option value="low">low</option><option value="medium" selected>medium</option><option value="high">high</option><option value="critical">critical</option></select>
        <input name="location" class="form-control mb-2" placeholder="{{ __('Location') }}" required>
        <input type="datetime-local" name="occurred_at" class="form-control mb-2" required>
        <textarea name="description" class="form-control mb-2" required></textarea>
        <button class="btn btn-danger">{{ __('Report incident') }}</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="tile"><table class="table table-hover mb-0"><tbody>
    @foreach($incidents as $incident)
      <tr><td><a href="{{ route('hotel.security.incidents.show', $incident) }}">{{ $incident->incident_no }}</a></td><td>{{ $incident->title }}</td><td>{{ $incident->status }}</td></tr>
    @endforeach
    </tbody></table></div>
  </div>
</div>
@endsection