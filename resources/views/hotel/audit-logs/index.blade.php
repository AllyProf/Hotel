@extends('layouts.app')

@section('title', __('System audit'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-shield"></i> {{ __('System audit') }}</h1>
      <p>{{ __('Who changed what in this hotel — settings, staff, auth, PMS, and physical security actions.') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('System audit') }}</li>
    </ul>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'audit'])

  <div class="tile">
    <div class="tile-body">
      <form method="GET" class="form-row align-items-end mb-3">
        <div class="form-group col-md-2">
          <label>{{ __('Search') }}</label>
          <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Summary, event, or subject') }}">
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('Event') }}</label>
          <select name="event" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($eventNames as $event)
              <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('Category') }}</label>
          <select name="category" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($categories as $category)
              <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('Actor') }}</label>
          <select name="actor_user_id" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($actors as $actor)
              <option value="{{ $actor->id }}" @selected((string) request('actor_user_id') === (string) $actor->id)>{{ $actor->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-1">
          <label>{{ __('From') }}</label>
          <input type="date" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="form-group col-md-1">
          <label>{{ __('To') }}</label>
          <input type="date" name="to" class="form-control" value="{{ request('to') }}">
        </div>
        <div class="form-group col-md-2">
          <div class="animated-checkbox mt-4">
            <label>
              <input type="checkbox" name="impersonated" value="1" @checked(request()->boolean('impersonated'))>
              <span class="label-text">{{ __('Impersonated only') }}</span>
            </label>
          </div>
        </div>
        <div class="form-group col-md-2">
          <button class="btn btn-primary btn-block" type="submit">{{ __('Filter') }}</button>
        </div>
        <div class="form-group col-md-2">
          <a class="btn btn-outline-secondary btn-block" href="{{ route('hotel.audit-logs.export', request()->query()) }}">
            <i class="fa fa-download"></i> {{ __('Export CSV') }}
          </a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover table-bordered">
          <thead>
            <tr>
              <th>{{ __('When') }}</th>
              <th>{{ __('Actor') }}</th>
              <th>{{ __('Event') }}</th>
              <th>{{ __('Summary') }}</th>
              <th>{{ __('Subject') }}</th>
              <th>{{ __('IP') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($events as $event)
              <tr>
                <td>{{ $event->occurred_at?->format('Y-m-d H:i') ?? $event->created_at?->format('Y-m-d H:i') }}</td>
                <td>
                  {{ $event->actor?->name ?? '—' }}
                  @if($event->impersonator)
                    <div class="small text-muted">{{ __('via') }} {{ $event->impersonator->name }}</div>
                  @endif
                </td>
                <td><code>{{ $event->event }}</code></td>
                <td>{{ $event->summary }}</td>
                <td>{{ $event->subject_display ?? '—' }}</td>
                <td>{{ $event->ip_address ?? '—' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center text-muted">{{ __('No audit events yet. Sign-ins and tracked changes will appear here.') }}</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $events->links() }}
    </div>
  </div>
@endsection
