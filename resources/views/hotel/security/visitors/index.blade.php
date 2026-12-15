@extends('layouts.app')
@section('title', __('Visitors'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-id-card-o"></i> {{ __('Visitor register') }}</h1></div></div>
@include('hotel.security.partials.flash')
<div class="row">
  <div class="col-lg-4"><div class="tile"><div class="tile-body">
    <form method="POST" action="{{ route('hotel.security.visitors.check-in') }}">@csrf
      <input name="first_name" class="form-control mb-2" placeholder="{{ __('First name') }}" required>
      <input name="last_name" class="form-control mb-2" placeholder="{{ __('Last name') }}">
      <input name="host_name" class="form-control mb-2" placeholder="{{ __('Host') }}" required>
      <input name="purpose" class="form-control mb-2" placeholder="{{ __('Purpose') }}" required>
      <input name="badge_number" class="form-control mb-2" placeholder="{{ __('Badge (optional)') }}">
      <button class="btn btn-primary">{{ __('Check in') }}</button>
    </form>
  </div></div></div>
  <div class="col-lg-8"><table class="table table-sm"><thead><tr><th>{{ __('Code') }}</th><th>{{ __('Guest') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
  @foreach($visitors as $visitor)
    <tr><td>{{ $visitor->visitor_code }}</td><td>{{ $visitor->full_name }}</td><td>{{ $visitor->status }}</td>
    <td>@if($visitor->status === 'inside')
      <form method="POST" action="{{ route('hotel.security.visitors.check-out', $visitor) }}">@csrf<button class="btn btn-sm btn-warning">{{ __('Check out') }}</button></form>
    @endif</td></tr>
  @endforeach
  </tbody></table></div>
</div>
@endsection