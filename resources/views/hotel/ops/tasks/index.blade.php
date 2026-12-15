@extends('layouts.app')
@section('title', __('Ops Tasks'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-tasks"></i> {{ __('Ops tasks') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<ul class="nav nav-pills mb-3">
  @foreach(['open' => 'Open', 'done' => 'Done', 'all' => 'All'] as $key => $label)
    <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('hotel.ops.tasks.index', ['status' => $key]) }}">{{ __($label) }}</a></li>
  @endforeach
</ul>
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Title') }}</th><th>{{ __('Status') }}</th><th>{{ __('Assignee') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($tasks as $task)
    <tr>
      <td>{{ $task->reference }}</td>
      <td>{{ $task->title }}</td>
      <td>{{ $ui['task_statuses'][$task->status] ?? $task->status }}</td>
      <td>{{ $task->assignee?->name ?? '—' }}</td>
      <td class="text-end">
        @if(auth()->user()->hasPermission('ops.tasks.manage') && $task->status !== 'completed')
          <form method="POST" action="{{ route('hotel.ops.tasks.complete', $task) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Complete') }}</button></form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('No tasks.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@if(auth()->user()->hasPermission('ops.tasks.manage'))
<form method="POST" action="{{ route('hotel.ops.tasks.store') }}" class="card card-body mt-3">
  @csrf
  <h5>{{ __('New task') }}</h5>
  <div class="row g-2">
    <div class="col-md-4"><input name="title" class="form-control" placeholder="{{ __('Title') }}" required></div>
    <div class="col-md-3"><input name="department" class="form-control" placeholder="{{ __('Department') }}"></div>
    <div class="col-md-2">
      <select name="assigned_to" class="form-control"><option value="">{{ __('Unassigned') }}</option>
        @foreach($staffOptions as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
      </select>
    </div>
    <div class="col-md-3"><button class="btn btn-primary">{{ __('Create') }}</button></div>
  </div>
</form>
@endif
@endsection