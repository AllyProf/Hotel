@extends('layouts.app')

@section('title', __('Activity Logs'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-history"></i> {{ __('Activity Logs') }}</h1>
      <p>{{ __('Platform audit trail for admin actions') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Activity Logs') }}</li>
    </ul>
  </div>

  <div class="tile">
    <div class="tile-body">
      <form method="GET" class="form-row align-items-end mb-3">
        <div class="form-group col-md-3">
          <label>{{ __('Search') }}</label>
          <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Summary or action') }}">
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('Action') }}</label>
          <select name="action" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($actions as $action)
              <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Hotel') }}</label>
          <select name="hotel_id" class="form-control">
            <option value="">{{ __('All') }}</option>
            @foreach($hotels as $hotel)
              <option value="{{ $hotel->id }}" @selected((string) request('hotel_id') === (string) $hotel->id)>{{ $hotel->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <label>{{ __('From') }}</label>
          <input type="date" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="form-group col-md-2">
          <button class="btn btn-primary btn-block" type="submit">{{ __('Filter') }}</button>
        </div>
        <div class="form-group col-md-2">
          <a class="btn btn-outline-secondary btn-block" href="{{ route('admin.activity-logs.export', request()->query()) }}">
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
              <th>{{ __('Action') }}</th>
              <th>{{ __('Summary') }}</th>
              <th>{{ __('Hotel') }}</th>
              <th>{{ __('IP') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($logs as $log)
              <tr>
                <td>{{ $log->occurred_at?->format('Y-m-d H:i') ?? $log->created_at?->format('Y-m-d H:i') }}</td>
                <td>
                  {{ $log->user?->name ?? '—' }}
                  @if($log->impersonator_user_id && $log->relationLoaded('impersonator') && $log->impersonator)
                    <div class="small text-muted">{{ __('via') }} {{ $log->impersonator->name }}</div>
                  @endif
                </td>
                <td><code>{{ $log->action }}</code></td>
                <td>{{ $log->summary }}</td>
                <td>{{ $log->hotel?->name ?? '—' }}</td>
                <td>{{ $log->ip_address ?? '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">{{ __('No activity yet. Admin actions will appear here.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $logs->links() }}
    </div>
  </div>
@endsection
