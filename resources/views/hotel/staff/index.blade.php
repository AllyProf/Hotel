@extends('layouts.app')

@section('title', __('Staff'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-users"></i> {{ __('Staff') }}</h1>
      <p>{{ __('Manage team members and their access') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Staff') }}</li>
    </ul>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'staff'])

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title">{{ __('Staff directory') }}</h3>
          <p>
            <a class="btn btn-outline-primary" href="{{ route('hotel.staff.export', ['format' => 'csv'] + request()->query()) }}">
              <i class="fa fa-download"></i> {{ __('CSV') }}
            </a>
            <a class="btn btn-outline-primary" href="{{ route('hotel.staff.export', ['format' => 'xlsx'] + request()->query()) }}">
              <i class="fa fa-file-excel-o"></i> {{ __('Excel') }}
            </a>
            @if($canManageStaff)
              <a class="btn btn-outline-primary" href="{{ route('hotel.invitations.index') }}">
                <i class="fa fa-envelope"></i> {{ __('Invitations') }}
              </a>
              <a class="btn btn-primary icon-btn" href="{{ route('hotel.staff.create') }}">
                <i class="fa fa-plus"></i> {{ __('Add staff') }}
              </a>
            @endif
          </p>
        </div>
        <div class="tile-body">
          @isset($stats)
            <div class="row mb-3 text-center">
              @foreach([
                \App\Models\User::STATUS_ACTIVE => ['key' => 'active', 'label' => __('Active')],
                \App\Models\User::STATUS_PENDING_ACTIVATION => ['key' => 'pending_activation', 'label' => __('Pending')],
                \App\Models\User::STATUS_SUSPENDED => ['key' => 'suspended', 'label' => __('Suspended')],
                \App\Models\User::STATUS_LOCKED => ['key' => 'locked', 'label' => __('Locked')],
                \App\Models\User::STATUS_ARCHIVED => ['key' => 'archived', 'label' => __('Archived')],
              ] as $statusValue => $meta)
                <div class="col">
                  <a href="{{ route('hotel.staff.index', ['account_status' => $statusValue]) }}" class="d-block p-2 border rounded">
                    <strong>{{ $stats[$meta['key']] ?? 0 }}</strong><br><small>{{ $meta['label'] }}</small>
                  </a>
                </div>
              @endforeach
            </div>
          @endisset
          <form method="GET" action="{{ route('hotel.staff.index') }}" class="row mb-3">
            <div class="col-md-4 form-group">
              <label for="staff-search">{{ __('Search') }}</label>
              <input id="staff-search" class="form-control" type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Name, employee ID, email, phone…') }}">
            </div>
            <div class="col-md-2 form-group">
              <label for="staff-department">{{ __('Department') }}</label>
              <select id="staff-department" class="form-control" name="department_id">
                <option value="">{{ __('All departments') }}</option>
                @foreach($departments as $department)
                  <option value="{{ $department->id }}" @selected((int) $filters['department_id'] === (int) $department->id)>{{ $department->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2 form-group">
              <label for="staff-role">{{ __('Role') }}</label>
              <select id="staff-role" class="form-control" name="role_id">
                <option value="">{{ __('All roles') }}</option>
                @foreach($roles as $role)
                  <option value="{{ $role->id }}" @selected((int) $filters['role_id'] === (int) $role->id)>{{ $role->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2 form-group">
              <label for="staff-status">{{ __('Status') }}</label>
              <select id="staff-status" class="form-control" name="account_status">
                <option value="">{{ __('All statuses') }}</option>
                @foreach([
                  \App\Models\User::STATUS_ACTIVE => __('Active'),
                  \App\Models\User::STATUS_INACTIVE => __('Inactive'),
                  \App\Models\User::STATUS_PENDING_ACTIVATION => __('Pending activation'),
                  \App\Models\User::STATUS_SUSPENDED => __('Suspended'),
                  \App\Models\User::STATUS_LOCKED => __('Locked'),
                  \App\Models\User::STATUS_ARCHIVED => __('Archived'),
                ] as $value => $label)
                  <option value="{{ $value }}" @selected($filters['account_status'] === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2 form-group d-flex align-items-end">
              <button class="btn btn-primary mr-2" type="submit">{{ __('Filter') }}</button>
              <a class="btn btn-secondary" href="{{ route('hotel.staff.index') }}">{{ __('Clear') }}</a>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-hover table-bordered">
              <thead>
                <tr>
                  <th>#</th>
                  <th>{{ __('Employee ID') }}</th>
                  <th>{{ __('Name') }}</th>
                  <th>{{ __('Job title') }}</th>
                  <th>{{ __('Email') }}</th>
                  <th>{{ __('Department') }}</th>
                  <th>{{ __('Role') }}</th>
                  <th>{{ __('Branch') }}</th>
                  <th>{{ __('Status') }}</th>
                  <th>{{ __('Last login') }}</th>
                  <th>{{ __('Actions') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($staff as $member)
                  <tr>
                    <td>{{ $staff->firstItem() + $loop->index }}</td>
                    <td>{{ $member->employee_id ?: '—' }}</td>
                    <td>
                      @if($member->avatarUrl())
                        <img src="{{ $member->avatarUrl() }}" alt="" style="width:28px;height:28px;border-radius:50%;object-fit:cover;" class="mr-1">
                      @endif
                      <strong>{{ $member->displayName() }}</strong>
                    </td>
                    <td>{{ $member->job_title ?: '—' }}</td>
                    <td>{{ $member->email }}</td>
                    <td>{{ $member->department?->name ?? '—' }}</td>
                    <td>{{ $member->hotelRole?->name ?? '—' }}</td>
                    <td>{{ $member->branch?->name ?? '—' }}</td>
                    <td>
                      @php
                        $statusClass = match($member->account_status) {
                          \App\Models\User::STATUS_ACTIVE => 'success',
                          \App\Models\User::STATUS_PENDING_ACTIVATION => 'info',
                          \App\Models\User::STATUS_LOCKED => 'danger',
                          \App\Models\User::STATUS_SUSPENDED => 'warning',
                          default => 'secondary',
                        };
                      @endphp
                      <span class="badge badge-{{ $statusClass }}">{{ __(ucwords(str_replace('_', ' ', $member->account_status))) }}</span>
                    </td>
                    <td>{{ $member->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td class="text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.staff.show', $member) }}">{{ __('View') }}</a>
                      @if($canManageStaff)
                        <a class="btn btn-sm btn-primary" href="{{ route('hotel.staff.edit', $member) }}">{{ __('Edit') }}</a>
                        @if($member->account_status === \App\Models\User::STATUS_ARCHIVED)
                          <form action="{{ route('hotel.staff.restore', $member) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-secondary">{{ __('Restore') }}</button></form>
                        @elseif(! auth()->user()->is($member))
                          <form action="{{ route('hotel.staff.archive', $member) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-warning">{{ __('Archive') }}</button></form>
                        @endif
                        @if($member->account_status === \App\Models\User::STATUS_LOCKED)
                          <form action="{{ route('hotel.staff.unlock', $member) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-primary">{{ __('Unlock') }}</button></form>
                        @endif
                        @if(! auth()->user()->is($member))
                          <form action="{{ route('hotel.staff.destroy', $member) }}" method="POST" class="d-inline js-swal-delete">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" data-title="{{ __('Remove staff?') }}" data-text="{{ __('This will remove :name from your team.', ['name' => $member->displayName()]) }}">
                              <i class="fa fa-trash"></i>
                            </button>
                          </form>
                        @endif
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="11" class="text-center text-muted py-4">
                      {{ __('No staff match these filters.') }}
                      @if($canManageStaff)
                        <a href="{{ route('hotel.staff.create') }}">{{ __('Add a team member') }}</a>.
                      @endif
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          {{ $staff->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
