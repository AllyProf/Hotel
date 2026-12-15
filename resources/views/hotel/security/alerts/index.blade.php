@extends('layouts.app')
@section('title', __('Alerts'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-bell"></i> {{ __('Emergency alerts') }}</h1></div></div>
@include('hotel.security.partials.flash')
<table class="table table-hover"><thead><tr><th>{{ __('Title') }}</th><th>{{ __('Severity') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
@foreach($alerts as $alert)
  <tr>
    <td>{{ $alert->title }}<br><small>{{ $alert->message }}</small></td>
    <td>{{ $alert->severity }}</td>
    <td>{{ $alert->status }}</td>
    <td>
      @if(in_array($alert->status, ['open','acknowledged'], true))
        <form method="POST" action="{{ route('hotel.security.alerts.acknowledge', $alert) }}" class="d-inline">@csrf<button class="btn btn-sm btn-info">{{ __('Ack') }}</button></form>
        <form method="POST" action="{{ route('hotel.security.alerts.resolve', $alert) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Resolve') }}</button></form>
      @endif
    </td>
  </tr>
@endforeach
</tbody></table>
{{ $alerts->links() }}
@endsection