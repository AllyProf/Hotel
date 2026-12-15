@extends('layouts.app')

@section('title', $department->name)

@section('content')
  <style>
    .dept-hub-stats {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
      margin-bottom: 16px;
    }

    @media (min-width: 720px) {
      .dept-hub-stats {
        grid-template-columns: repeat(4, minmax(0, 1fr));
      }
    }

    .dept-hub-stat {
      margin: 0;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      background: #fff;
      min-width: 0;
    }

    .dept-hub-stat .tile-body {
      padding: 12px 14px;
    }

    .dept-hub-stat__label {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.03em;
      text-transform: uppercase;
      color: #6b7280;
    }

    .dept-hub-stat__value {
      margin-top: 4px;
      font-size: 22px;
      font-weight: 700;
      line-height: 1.2;
      color: #111827;
      word-break: break-word;
    }

    .dept-hub-stat__value--text {
      font-size: 15px;
    }

    .dept-hub-panels {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 14px;
      margin-bottom: 16px;
      align-items: start;
    }

    @media (min-width: 640px) {
      .dept-hub-panels {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    .dept-hub-panel {
      margin: 0;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      background: #fff;
      overflow: hidden;
      min-width: 0;
    }

    .dept-hub-panel--shortcuts {
      grid-column: 1 / -1;
    }

    .dept-hub-panel .tile-title {
      margin: 0;
      padding: 12px 14px;
      font-size: 14px;
      border-bottom: 1px solid #e5e7eb;
      background: #f8fafc;
    }

    .dept-hub-panel .tile-body {
      padding: 12px 14px;
    }

    .dept-hub-panel--scroll .tile-body {
      max-height: 280px;
      overflow: auto;
    }

    .dept-hub-links {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 8px;
    }

    @media (min-width: 560px) {
      .dept-hub-links {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (min-width: 900px) {
      .dept-hub-links {
        grid-template-columns: repeat(4, minmax(0, 1fr));
      }
    }

    @media (min-width: 1200px) {
      .dept-hub-links {
        grid-template-columns: repeat(5, minmax(0, 1fr));
      }
    }

    .dept-hub-link {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 8px;
      min-height: 40px;
      padding: 8px 10px;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      background: #fff;
      color: #111827;
      font-size: 12px;
      font-weight: 600;
      line-height: 1.25;
      text-decoration: none;
      transition: border-color .15s ease, background-color .15s ease;
    }

    .dept-hub-link:hover,
    .dept-hub-link:focus {
      border-color: #9b1c1c;
      background: #fff5f5;
      color: #9b1c1c;
      text-decoration: none;
    }

    .dept-hub-assign {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 14px;
      align-items: start;
    }

    @media (min-width: 720px) {
      .dept-hub-assign {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    html[data-hotel-theme="dark"] .dept-hub-stat,
    html[data-hotel-theme="dark"] .dept-hub-panel,
    html[data-hotel-theme="dark"] .dept-hub-link {
      background: #1b1f24;
      border-color: rgba(255, 255, 255, 0.12);
      color: #eef1f4;
    }

    html[data-hotel-theme="dark"] .dept-hub-panel .tile-title {
      background: rgba(255, 255, 255, 0.04);
      border-bottom-color: rgba(255, 255, 255, 0.1);
      color: #eef1f4;
    }

    html[data-hotel-theme="dark"] .dept-hub-stat__value {
      color: #eef1f4;
    }

    html[data-hotel-theme="dark"] .dept-hub-stat__label {
      color: #a7b0ba;
    }

    html[data-hotel-theme="dark"] .dept-hub-link:hover,
    html[data-hotel-theme="dark"] .dept-hub-link:focus {
      border-color: #f87171;
      background: rgba(248, 113, 113, 0.12);
      color: #fecaca;
    }
  </style>

  <div class="app-title">
    <div>
      <h1><i class="fa fa-sitemap"></i> {{ $department->name }}</h1>
      <p class="text-muted mb-0">
        {{ $type_label }}
        @if($department->code)
          · {{ $department->code }}
        @endif
      </p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('hotel.departments.index') }}">{{ __('Departments') }}</a></li>
      <li class="breadcrumb-item">{{ $department->name }}</li>
    </ul>
  </div>

  @if(!empty($canManage))
    <div class="tile mb-3">
      <h3 class="tile-title">{{ __('Edit department') }}</h3>
      <div class="tile-body">
        <form method="POST" action="{{ route('hotel.departments.update', $department) }}" class="row">
          @csrf
          @method('PUT')
          <div class="col-md-3 form-group">
            <label>{{ __('Name') }}</label>
            <input class="form-control" name="name" value="{{ old('name', $department->name) }}" required maxlength="120">
          </div>
          <div class="col-md-2 form-group">
            <label>{{ __('Code') }}</label>
            <input class="form-control" name="code" value="{{ old('code', $department->code) }}" maxlength="16">
          </div>
          <div class="col-md-3 form-group">
            <label>{{ __('Module shortcuts') }}</label>
            <select class="form-control" name="department_type">
              <option value="">{{ __('None (custom)') }}</option>
              @foreach(($types ?? []) as $typeKey => $typeMeta)
                <option value="{{ $typeKey }}" @selected(old('department_type', $department->department_type) === $typeKey)>
                  {{ $typeMeta['label'] ?? $typeKey }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-2 form-group d-flex align-items-end">
            <label class="mb-2">
              <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active))>
              {{ __('Active') }}
            </label>
          </div>
          <div class="col-md-2 form-group d-flex align-items-end">
            <button class="btn btn-primary" type="submit">{{ __('Save') }}</button>
          </div>
        </form>
      </div>
    </div>
  @endif

  <div class="dept-hub-stats">
    <div class="dept-hub-stat tile mb-0">
      <div class="tile-body">
        <div class="dept-hub-stat__label">{{ __('Staff') }}</div>
        <div class="dept-hub-stat__value">{{ $stats['staff'] }}</div>
      </div>
    </div>
    <div class="dept-hub-stat tile mb-0">
      <div class="tile-body">
        <div class="dept-hub-stat__label">{{ __('Open tasks') }}</div>
        <div class="dept-hub-stat__value">{{ $stats['open_tasks'] }}</div>
      </div>
    </div>
    <div class="dept-hub-stat tile mb-0">
      <div class="tile-body">
        <div class="dept-hub-stat__label">{{ __('Guest requests') }}</div>
        <div class="dept-hub-stat__value">{{ $stats['open_guest_requests'] }}</div>
      </div>
    </div>
    <div class="dept-hub-stat tile mb-0">
      <div class="tile-body">
        <div class="dept-hub-stat__label">{{ __('Manager') }}</div>
        <div class="dept-hub-stat__value dept-hub-stat__value--text">{{ $department->manager?->displayName() ?? __('—') }}</div>
      </div>
    </div>
  </div>

  <div class="dept-hub-panels">
    <div class="dept-hub-panel dept-hub-panel--shortcuts tile mb-0">
      <h3 class="tile-title">{{ __('Module shortcuts') }}</h3>
      <div class="tile-body">
        <p class="small text-muted mb-2">{{ __('Opens existing screens — modules are not duplicated.') }}</p>
        <div class="dept-hub-links">
          @forelse($links as $link)
            <a href="{{ $link['url'] }}" class="dept-hub-link">{{ $link['label'] }}</a>
          @empty
            <p class="text-muted mb-0" style="grid-column: 1 / -1;">{{ __('No mapped modules for this department type.') }}</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="dept-hub-panel dept-hub-panel--scroll tile mb-0">
      <h3 class="tile-title">{{ __('Open ops tasks') }}</h3>
      <div class="tile-body">
        @forelse($open_tasks as $task)
          <div class="mb-2 pb-2 border-bottom">
            <div class="font-weight-bold">{{ $task->title }}</div>
            <div class="small text-muted">{{ $task->reference }} · {{ $task->status }}</div>
          </div>
        @empty
          <p class="text-muted mb-0">{{ __('No open tasks for this department.') }}</p>
        @endforelse
        <a href="{{ route('hotel.ops.tasks.index') }}" class="btn btn-sm btn-link px-0">{{ __('All ops tasks') }}</a>
      </div>
    </div>

    <div class="dept-hub-panel dept-hub-panel--scroll tile mb-0">
      <h3 class="tile-title">{{ __('Guest requests') }}</h3>
      <div class="tile-body">
        @forelse($open_guest_requests as $req)
          <div class="mb-2 pb-2 border-bottom">
            <div class="font-weight-bold">{{ $req->title }}</div>
            <div class="small text-muted">{{ $req->reference }} · {{ $req->status }}</div>
          </div>
        @empty
          <p class="text-muted mb-0">{{ __('No open guest requests.') }}</p>
        @endforelse
        <a href="{{ route('hotel.guest-services.index') }}" class="btn btn-sm btn-link px-0">{{ __('Guest services') }}</a>
      </div>
    </div>
  </div>

  <div class="dept-hub-assign">
    <div class="dept-hub-panel tile mb-0">
      <h3 class="tile-title">{{ __('Department staff') }}</h3>
      <div class="tile-body">
        <ul class="list-unstyled mb-0">
          @forelse($department->staff as $member)
            <li class="mb-2">
              <strong>{{ $member->displayName() }}</strong>
              <span class="text-muted small">· {{ $member->hotelRole?->name ?? __('No role') }}</span>
              @if((int) $department->manager_user_id === (int) $member->id)
                <span class="badge badge-primary">{{ __('Manager') }}</span>
              @endif
            </li>
          @empty
            <li class="text-muted">{{ __('No staff assigned yet.') }}</li>
          @endforelse
        </ul>
      </div>
    </div>

    @if($canManage)
      <div class="dept-hub-panel tile mb-0">
        <h3 class="tile-title">{{ __('Manage assignment') }}</h3>
        <div class="tile-body">
          <form method="POST" action="{{ route('hotel.departments.manager', $department) }}" class="mb-4">
            @csrf
            <label class="font-weight-bold">{{ __('Department manager') }}</label>
            <select name="manager_user_id" class="form-control mb-2">
              <option value="">{{ __('Unassigned') }}</option>
              @foreach($assignableStaff as $person)
                <option value="{{ $person->id }}" @selected((int) $department->manager_user_id === (int) $person->id)>
                  {{ $person->displayName() }}
                </option>
              @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Save manager') }}</button>
          </form>

          <form method="POST" action="{{ route('hotel.departments.staff', $department) }}">
            @csrf
            <label class="font-weight-bold">{{ __('Staff in this department') }}</label>
            <div class="border rounded p-2 mb-2" style="max-height: 220px; overflow: auto;">
              @forelse($assignableStaff as $person)
                <label class="d-block mb-1">
                  <input type="checkbox" name="staff_ids[]" value="{{ $person->id }}"
                    @checked((int) $person->hotel_department_id === (int) $department->id)>
                  {{ $person->displayName() }}
                </label>
              @empty
                <span class="text-muted">{{ __('No staff available.') }}</span>
              @endforelse
            </div>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Save staff') }}</button>
          </form>
        </div>
      </div>
    @endif
  </div>
@endsection
