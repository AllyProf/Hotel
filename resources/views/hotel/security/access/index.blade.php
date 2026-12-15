@extends('layouts.app')
@section('title', __('Access Control'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-key"></i> {{ __('Access Control') }}</h1></div></div>
@include('hotel.security.partials.flash')
<div class="row">
  <div class="col-lg-5 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('New credential') }}</h3><div class="tile-body">
      <form method="POST" action="{{ route('hotel.security.access.credentials.store') }}">@csrf
        <div class="form-group"><label>{{ __('Access code') }}</label><input name="credential_code" class="form-control" required></div>
        <div class="form-group"><label>{{ __('Personnel') }}</label><select name="personnel_id" class="form-control"><option value="">{{ __('—') }}</option>@foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->user?->name }}</option>@endforeach</select></div>
        <button class="btn btn-primary" type="submit">{{ __('Issue credential') }}</button>
      </form>
    </div></div>
    <div class="tile mt-3"><h3 class="tile-title">{{ __('Manual access log') }}</h3><div class="tile-body">
      <form method="POST" action="{{ route('hotel.security.access.manual') }}">@csrf
        <div class="form-group"><label>{{ __('Access point') }}</label><input name="access_point" class="form-control" required></div>
        <div class="form-group"><label>{{ __('Decision') }}</label><select name="decision" class="form-control"><option value="granted">granted</option><option value="denied">denied</option></select></div>
        <div class="form-group"><label>{{ __('Direction') }}</label><select name="event_type" class="form-control"><option value="entry">entry</option><option value="exit">exit</option></select></div>
        <button class="btn btn-secondary" type="submit">{{ __('Log') }}</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-7 mb-4">
    <div class="tile"><h3 class="tile-title">{{ __('Credentials') }}</h3><table class="table table-sm"><tbody>
    @foreach($credentials as $c)
      <tr><td>****{{ $c->credential_last4 }}</td><td>{{ $c->status }}</td>
      <td><form method="POST" action="{{ route('hotel.security.access.credentials.revoke', $c) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">revoke</button></form></td></tr>
    @endforeach
    </tbody></table></div>
    <div class="tile mt-3"><h3 class="tile-title">{{ __('Recent events') }}</h3><table class="table table-sm"><tbody>
    @foreach($events as $e)
      <tr><td>{{ $e->occurred_at }}</td><td>{{ $e->access_point }}</td><td>{{ $e->decision }}</td><td>{{ $e->detail }}</td></tr>
    @endforeach
    </tbody></table></div>
  </div>
</div>
@endsection