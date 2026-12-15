@extends('layouts.app')
@section('title', __('Patrols'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-map-marker"></i> {{ __('Patrols & Checkpoints') }}</h1></div></div>
@include('hotel.security.partials.flash')
@if($myPersonnel)
<div class="tile mb-3"><div class="tile-body">
  <form method="POST" action="{{ route('hotel.security.patrols.scan') }}">@csrf
    <label>{{ __('Scan checkpoint') }} (public_id)</label>
    <input name="checkpoint_public_id" class="form-control mb-2" required>
    <button class="btn btn-success">{{ __('Verify scan') }}</button>
  </form>
</div></div>
@endif
<div class="row">
  <div class="col-lg-4">
    <div class="tile mb-3"><h3>{{ __('New checkpoint') }}</h3>
      <form method="POST" action="{{ route('hotel.security.checkpoints.store') }}">@csrf
        <input name="name" class="form-control mb-2" placeholder="{{ __('Name') }}" required>
        <input name="location" class="form-control mb-2" placeholder="{{ __('Location') }}" required>
        <button class="btn btn-primary">{{ __('Create') }}</button>
      </form>
    </div>
    <ul class="list-group">@foreach($checkpoints as $cp)
      <li class="list-group-item">{{ $cp->name }}<br><small>{{ $cp->public_id }}</small>
        <a href="{{ route('hotel.security.checkpoints.qr', $cp) }}" target="_blank" class="btn btn-sm btn-link">QR</a>
      </li>
    @endforeach</ul>
  </div>
  <div class="col-lg-8">
    <form method="POST" action="{{ route('hotel.security.patrols.store') }}" class="tile p-3 mb-3">@csrf
      <h3>{{ __('Schedule patrol') }}</h3>
      <input name="name" class="form-control mb-2" required>
      <select name="assigned_personnel_id" class="form-control mb-2">@foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->user?->name }}</option>@endforeach</select>
      <input type="datetime-local" name="starts_at" class="form-control mb-2" required>
      <input type="datetime-local" name="ends_at" class="form-control mb-2" required>
      <select name="checkpoint_ids[]" class="form-control mb-2" multiple required>@foreach($checkpoints as $cp)<option value="{{ $cp->id }}">{{ $cp->name }}</option>@endforeach</select>
      <button class="btn btn-primary">{{ __('Schedule') }}</button>
    </form>
    <table class="table table-sm"><thead><tr><th>{{ __('Patrol') }}</th><th>{{ __('Assignee') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
    @foreach($patrols as $patrol)
      <tr><td>{{ $patrol->name }}</td><td>{{ $patrol->assignedPersonnel?->user?->name }}</td><td>{{ $patrol->status }}</td></tr>
    @endforeach
    </tbody></table>
  </div>
</div>
@endsection