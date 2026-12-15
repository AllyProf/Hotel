<table class="table table-hover table-sm hr-table">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
  <tbody>
    @forelse($payload['leave_requests'] ?? [] as $leave)
      <tr>
        <td>{{ $leave->reference }}</td>
        <td>{{ $leave->user?->name }}</td>
        <td>{{ $leave->starts_on->format('Y-m-d') }} – {{ $leave->ends_on->format('Y-m-d') }}</td>
        <td>{{ $leave->status }}</td>
        <td>
          @if($leave->status === 'pending' && auth()->user()->hasAnyPermission(['hr.leave.approve', 'hr.manage']))
            <form method="POST" action="{{ route('hotel.hr.leave.approve', $leave) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Approve') }}</button></form>
            <form method="POST" action="{{ route('hotel.hr.leave.reject', $leave) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-muted">{{ __('No leave requests.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@if(auth()->user()->hasAnyPermission(['hr.leave.apply', 'hr.manage', 'staff.view']))
<form method="POST" action="{{ route('hotel.hr.leave.store') }}" class="card card-body mt-3">@csrf
  <div class="row g-2">
    <div class="col-md-2">
      <select name="leave_type" class="form-control">
        @foreach(config('hotel_ops.leave_types', []) as $key => $label)
          <option value="{{ $key }}">{{ __($label) }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2"><input type="date" name="starts_on" class="form-control" required></div>
    <div class="col-md-2"><input type="date" name="ends_on" class="form-control" required></div>
    <div class="col-md-4"><input name="reason" class="form-control" placeholder="{{ __('Reason') }}"></div>
    <div class="col-md-2"><button class="btn btn-hr">{{ __('Apply') }}</button></div>
  </div>
</form>
@endif