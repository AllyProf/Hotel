@php $staff = $payload['staff'] ?? null; @endphp

<div class="hr-toolbar">
  @if($canManageStaff)
    <a href="{{ route('hotel.staff.create') }}" class="btn btn-hr"><i class="fa fa-plus"></i>{{ __('Add staff') }}</a>
  @endif
  <form method="GET" action="{{ route('hotel.hr.index') }}" class="d-flex flex-wrap">
    <input type="hidden" name="tab" value="team">
    <input class="form-control mr-2 mb-2" type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search team…') }}">
    <select class="form-control mr-2 mb-2" name="department_id" aria-label="{{ __('Department') }}">
      <option value="">{{ __('All departments') }}</option>
      @foreach($departments as $department)
        <option value="{{ $department->id }}" @selected((int) $filters['department_id'] === (int) $department->id)>{{ $department->name }}</option>
      @endforeach
    </select>
    <select class="form-control mr-2 mb-2" name="account_status" aria-label="{{ __('Status') }}">
      <option value="">{{ __('All statuses') }}</option>
      @foreach([
        \App\Models\User::STATUS_ACTIVE => __('Active'),
        \App\Models\User::STATUS_INACTIVE => __('Inactive'),
        \App\Models\User::STATUS_PENDING_ACTIVATION => __('Pending activation'),
        \App\Models\User::STATUS_SUSPENDED => __('Suspended'),
        \App\Models\User::STATUS_LOCKED => __('Locked'),
      ] as $value => $label)
        <option value="{{ $value }}" @selected($filters['account_status'] === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <button class="btn btn-hr-outline mb-2" type="submit">{{ __('Filter') }}</button>
  </form>
</div>

<div class="hr-content">
  @if($staff && $staff->isNotEmpty())
    <div class="table-responsive">
      <table class="table table-bordered table-hover hr-table mb-0">
        <thead>
          <tr>
            <th>{{ __('Name') }}</th>
            <th>{{ __('Employee ID') }}</th>
            <th>{{ __('Email') }}</th>
            <th>{{ __('Department') }}</th>
            <th>{{ __('Role') }}</th>
            <th>{{ __('Branch') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Last login') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach($staff as $member)
            <tr>
              <td><strong>{{ $member->displayName() }}</strong></td>
              <td>{{ $member->employee_id ?: '—' }}</td>
              <td>{{ $member->email }}</td>
              <td>{{ $member->department?->name ?? '—' }}</td>
              <td>{{ $member->hotelRole?->name ?? '—' }}</td>
              <td>{{ $member->branch?->name ?? '—' }}</td>
              <td>
                <span class="badge badge-{{ $member->account_status === \App\Models\User::STATUS_ACTIVE ? 'success' : ($member->account_status === \App\Models\User::STATUS_LOCKED ? 'danger' : 'secondary') }}">
                  {{ __(ucwords(str_replace('_', ' ', $member->account_status))) }}
                </span>
              </td>
              <td>{{ $member->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
              <td class="text-nowrap">
                <a href="{{ route('hotel.staff.show', $member) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                @if($canManageStaff)
                  <a href="{{ route('hotel.staff.edit', $member) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($staff->hasPages())
      <div class="mt-3">{{ $staff->links() }}</div>
    @endif
  @else
    <p class="text-muted py-4 mb-0">
      {{ __('No staff match these filters.') }}
      @if($canManageStaff)<a href="{{ route('hotel.staff.create') }}">{{ __('Add a team member') }}</a>.@endif
    </p>
  @endif
</div>
