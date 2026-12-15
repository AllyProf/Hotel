@extends('layouts.app')

@section('title', __('Support Tickets'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-ticket"></i> {{ __('Support Tickets') }}</h1>
      <p>{{ __('Platform support inbox') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Support Tickets') }}</li>
    </ul>
  </div>

  <div class="tile">
    <div class="tile-title-w-btn">
      <h3 class="title">{{ __('Tickets') }}</h3>
      <p><a class="btn btn-primary icon-btn" href="{{ route('admin.support-tickets.create') }}"><i class="fa fa-plus"></i> {{ __('New ticket') }}</a></p>
    </div>
    <div class="tile-body">
      <form method="GET" class="form-row align-items-end mb-3">
        <div class="form-group col-md-4"><input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Search') }}"></div>
        <div class="form-group col-md-2">
          <select name="status" class="form-control">
            <option value="">{{ __('Status') }}</option>
            @foreach($statuses as $k => $label)<option value="{{ $k }}" @selected(request('status')===$k)>{{ __($label) }}</option>@endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <select name="priority" class="form-control">
            <option value="">{{ __('Priority') }}</option>
            @foreach($priorities as $k => $label)<option value="{{ $k }}" @selected(request('priority')===$k)>{{ __($label) }}</option>@endforeach
          </select>
        </div>
        <div class="form-group col-md-2"><button class="btn btn-primary btn-block" type="submit">{{ __('Filter') }}</button></div>
      </form>
      <div class="table-responsive">
        <table class="table table-hover table-bordered">
          <thead>
            <tr>
              <th>{{ __('Ticket') }}</th>
              <th>{{ __('Subject') }}</th>
              <th>{{ __('Hotel') }}</th>
              <th>{{ __('Priority') }}</th>
              <th>{{ __('Status') }}</th>
              <th>{{ __('Assignee') }}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse($tickets as $ticket)
              <tr>
                <td>{{ $ticket->ticket_no }}</td>
                <td>{{ $ticket->subject }}</td>
                <td>{{ $ticket->hotel?->name ?? '—' }}</td>
                <td>{{ __($priorities[$ticket->priority] ?? $ticket->priority) }}</td>
                <td><span class="badge {{ $ticket->statusBadgeClass() }}">{{ __($statuses[$ticket->status] ?? $ticket->status) }}</span></td>
                <td>{{ $ticket->assignee?->name ?? '—' }}</td>
                <td><a href="{{ route('admin.support-tickets.show', $ticket) }}" class="btn btn-sm btn-primary">{{ __('Open') }}</a></td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted">{{ __('No tickets yet.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $tickets->links() }}
    </div>
  </div>
@endsection
