@extends('layouts.app')

@section('title', $ticket->ticket_no)

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-ticket"></i> {{ $ticket->ticket_no }}</h1>
      <p>{{ $ticket->subject }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('admin.support-tickets.index') }}">{{ __('Support Tickets') }}</a></li>
      <li class="breadcrumb-item">{{ $ticket->ticket_no }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-8">
      <div class="tile mb-3">
        <h3 class="tile-title">{{ __('Request') }}</h3>
        <div class="tile-body">
          <p class="mb-1"><strong>{{ __('From') }}:</strong> {{ $ticket->requester_name ?? '—' }} {{ $ticket->requester_email ? '('.$ticket->requester_email.')' : '' }}</p>
          <p class="mb-1"><strong>{{ __('Hotel') }}:</strong> {{ $ticket->hotel?->name ?? '—' }}</p>
          <hr>
          <div style="white-space:pre-wrap;">{{ $ticket->body }}</div>
        </div>
      </div>

      <div class="tile mb-3">
        <h3 class="tile-title">{{ __('Conversation') }}</h3>
        <div class="tile-body">
          @forelse($ticket->replies as $reply)
            <div class="mb-3 p-2 border rounded {{ $reply->is_internal ? 'bg-light' : '' }}">
              <div class="d-flex justify-content-between">
                <strong>{{ $reply->user?->name ?? __('System') }}</strong>
                <small class="text-muted">{{ $reply->created_at?->format('Y-m-d H:i') }} @if($reply->is_internal)<span class="badge badge-secondary">{{ __('Internal') }}</span>@endif</small>
              </div>
              <div style="white-space:pre-wrap;">{{ $reply->body }}</div>
            </div>
          @empty
            <p class="text-muted mb-0">{{ __('No replies yet.') }}</p>
          @endforelse

          <hr>
          <form method="POST" action="{{ route('admin.support-tickets.reply', $ticket) }}">
            @csrf
            <div class="form-group">
              <label>{{ __('Add reply') }}</label>
              <textarea name="body" class="form-control" rows="4" required></textarea>
            </div>
            <label class="mb-3 d-block">
              <input type="checkbox" name="is_internal" value="1"> {{ __('Internal note (not for customer)') }}
            </label>
            <button type="submit" class="btn btn-primary">{{ __('Post reply') }}</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Manage') }}</h3>
        <div class="tile-body">
          <form method="POST" action="{{ route('admin.support-tickets.update', $ticket) }}">
            @csrf
            @method('PUT')
            <div class="form-group">
              <label>{{ __('Status') }}</label>
              <select name="status" class="form-control">
                @foreach($statuses as $k => $label)
                  <option value="{{ $k }}" @selected($ticket->status === $k)>{{ __($label) }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <label>{{ __('Priority') }}</label>
              <select name="priority" class="form-control">
                @foreach($priorities as $k => $label)
                  <option value="{{ $k }}" @selected($ticket->priority === $k)>{{ __($label) }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <label>{{ __('Assign to') }}</label>
              <select name="assigned_to" class="form-control">
                <option value="">{{ __('Unassigned') }}</option>
                @foreach($owners as $owner)
                  <option value="{{ $owner->id }}" @selected((int) $ticket->assigned_to === (int) $owner->id)>{{ $owner->name }}</option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block">{{ __('Save') }}</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
