@extends('layouts.app')
@section('title', __('IT Tickets'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-desktop"></i> {{ __('IT tickets') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Title') }}</th><th>{{ __('Priority') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($tickets as $ticket)
    <tr>
      <td>{{ $ticket->reference }}</td>
      <td>{{ $ticket->title }}</td>
      <td>{{ $ticket->priority }}</td>
      <td>{{ $ticket->status }}</td>
      <td>
        @if($ticket->status !== 'resolved' && auth()->user()->hasPermission('it.tickets.manage'))
          <form method="POST" action="{{ route('hotel.it.tickets.resolve', $ticket) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-success">{{ __('Resolve') }}</button>
          </form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('No tickets.') }}</td></tr>
  @endforelse
  </tbody>
</table>
<form method="POST" action="{{ route('hotel.it.tickets.store') }}" class="card card-body mt-3">@csrf
  <div class="row g-2">
    <div class="col-md-4"><input name="title" class="form-control" required placeholder="{{ __('Issue title') }}"></div>
    <div class="col-md-4"><input name="device_label" class="form-control" placeholder="{{ __('Device') }}"></div>
    <div class="col-md-4"><button class="btn btn-primary">{{ __('Report') }}</button></div>
  </div>
</form>
@endsection