@extends('layouts.app')

@section('title', __('Invitations'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-envelope"></i> {{ __('Invitations') }}</h1>
      <p>{{ __('Pending and historical staff activation invitations') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Invitations') }}</li>
    </ul>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'invitations'])

  <div class="tile">
    <div class="tile-title-w-btn">
      <h3 class="title">{{ __('Invitation queue') }}</h3>
      <p>
        <a class="btn btn-outline-secondary" href="{{ route('hotel.invitations.settings') }}">{{ __('Invitation settings') }}</a>
        <a class="btn btn-outline-secondary" href="{{ route('hotel.access-security.index') }}">{{ __('Access & Security') }}</a>
        <a class="btn btn-primary" href="{{ route('hotel.staff.create') }}">{{ __('Add staff') }}</a>
      </p>
    </div>
    <div class="tile-body">
      <form method="GET" class="form-inline mb-3">
        <select name="status" class="form-control mr-2">
          @foreach(['pending' => __('Pending'), 'accepted' => __('Accepted'), 'expired' => __('Expired'), 'revoked' => __('Revoked')] as $value => $label)
            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <button class="btn btn-primary" type="submit">{{ __('Filter') }}</button>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th>{{ __('Name') }}</th>
              <th>{{ __('Email') }}</th>
              <th>{{ __('Sent') }}</th>
              <th>{{ __('Expires') }}</th>
              <th>{{ __('Delivery') }}</th>
              <th>{{ __('Resends') }}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse($invitations as $row)
              <tr>
                <td>
                  <a href="{{ route('hotel.staff.show', $row) }}">{{ $row->displayName() }}</a>
                </td>
                <td>{{ $row->email }}</td>
                <td>{{ $row->invitation_sent_at?->format('Y-m-d H:i') ?? '—' }}</td>
                <td>{{ $row->invitation_expires_at?->format('Y-m-d H:i') ?? '—' }}</td>
                <td>{{ $row->invitation_delivery_status ?? '—' }}</td>
                <td>{{ (int) $row->invitation_resend_count }}</td>
                <td class="text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.staff.edit', $row) }}">{{ __('Edit') }}</a>
                  @if($status === 'pending')
                    <form action="{{ route('hotel.invitations.resend', $row) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-primary">{{ __('Resend') }}</button></form>
                    <form action="{{ route('hotel.invitations.revoke', $row) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-danger">{{ __('Revoke') }}</button></form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No invitations for this filter.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $invitations->links() }}
    </div>
  </div>
@endsection