@extends('layouts.app')
@section('title', __('Notifications'))
@section('content')
<div class="app-title">
  <div>
    <h1><i class="fa fa-bell"></i> {{ __('Ops notifications') }}
      @if($unread_count > 0)
        <span class="badge badge-danger ml-2">{{ $unread_count }}</span>
      @endif
    </h1>
  </div>
  @if($unread_count > 0)
    <form method="POST" action="{{ route('hotel.ops.notifications.read-all') }}" class="d-inline">
      @csrf
      <button class="btn btn-sm btn-primary">{{ __('Mark all read') }}</button>
    </form>
  @endif
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<table class="table table-hover table-sm">
  <thead>
    <tr>
      <th>{{ __('When') }}</th>
      <th>{{ __('Type') }}</th>
      <th>{{ __('Title') }}</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
  @forelse($notifications as $row)
    <tr class="{{ $row->read_at ? '' : 'font-weight-bold' }}">
      <td>{{ $row->created_at?->diffForHumans() }}</td>
      <td>{{ $row->type }}</td>
      <td>
        {{ $row->title }}
        @if($row->body)<br><small class="text-muted">{{ $row->body }}</small>@endif
      </td>
      <td class="text-end">
        @if($row->read_at === null)
          <form method="POST" action="{{ route('hotel.ops.notifications.read', $row) }}" class="d-inline">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">{{ __('Mark read') }}</button>
          </form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="4" class="text-muted">{{ __('No notifications.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@endsection