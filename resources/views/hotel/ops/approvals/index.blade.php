@extends('layouts.app')
@section('title', __('Approvals'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-check-square-o"></i> {{ __('Approvals inbox') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<ul class="nav nav-pills mb-3">
  @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
    <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('hotel.ops.approvals.index', ['status' => $key]) }}">{{ __($label) }}</a></li>
  @endforeach
</ul>
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Type') }}</th><th>{{ __('Title') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($approvals as $row)
    <tr>
      <td>{{ $row->reference }}</td>
      <td>{{ $ui['approval_types'][$row->approval_type] ?? $row->approval_type }}</td>
      <td>{{ $row->title }}<br><small class="text-muted">{{ $row->details }}</small></td>
      <td>{{ $row->amount !== null ? number_format((float) $row->amount, 2) : '—' }}</td>
      <td>{{ $ui['approval_statuses'][$row->status] ?? $row->status }}</td>
      <td class="text-end">
        @if($row->isPending() && auth()->user()->hasPermission('ops.approvals.manage'))
          <form method="POST" action="{{ route('hotel.ops.approvals.approve', $row) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Approve') }}</button></form>
          <form method="POST" action="{{ route('hotel.ops.approvals.reject', $row) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button></form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-muted">{{ __('No approvals.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@endsection