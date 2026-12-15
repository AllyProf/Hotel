@extends('layouts.app')

@section('title', __('Departments'))

@section('content')
  <style>
    .dept-card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 14px;
      align-items: stretch;
    }

    @media (min-width: 900px) {
      .dept-card-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (min-width: 1200px) {
      .dept-card-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
      }
    }

    .dept-card {
      display: flex;
      flex-direction: column;
      height: 100%;
      margin: 0;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      background: #fff;
      overflow: hidden;
    }

    .dept-card__body {
      display: flex;
      flex-direction: column;
      flex: 1 1 auto;
      padding: 14px;
    }

    .dept-card__top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 8px;
      margin-bottom: 8px;
    }

    .dept-card__code {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: #6b7280;
    }

    .dept-card__name {
      margin: 2px 0 0;
      font-size: 16px;
      font-weight: 700;
      color: #111827;
      line-height: 1.25;
    }

    .dept-card__type {
      margin: 0 0 8px;
      font-size: 12px;
      color: #6b7280;
    }

    .dept-card__meta {
      margin: 0 0 14px;
      font-size: 13px;
      color: #374151;
    }

    .dept-card__action {
      margin-top: auto;
    }

    html[data-hotel-theme="dark"] .dept-card {
      background: #1b1f24;
      border-color: rgba(255, 255, 255, 0.12);
    }

    html[data-hotel-theme="dark"] .dept-card__name {
      color: #eef1f4;
    }

    html[data-hotel-theme="dark"] .dept-card__code,
    html[data-hotel-theme="dark"] .dept-card__type {
      color: #a7b0ba;
    }

    html[data-hotel-theme="dark"] .dept-card__meta {
      color: #d1d5db;
    }
  </style>

  <div class="app-title">
    <div>
      <h1><i class="fa fa-sitemap"></i> {{ __('Departments') }}</h1>
      <p class="text-muted mb-0">{{ __('Build your hotel org chart. Create departments that match how you operate — nothing is fixed.') }}</p>
    </div>
  </div>

  @if(!empty($canManage))
    <div class="tile mb-3">
      <div class="tile-title-w-btn">
        <h3 class="title">{{ __('Create department') }}</h3>
        @if(!empty($hasSuggestedTemplates) && $departments->isEmpty())
          <form method="POST" action="{{ route('hotel.departments.seed-templates') }}" class="mb-0">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Import suggested starters') }}</button>
          </form>
        @endif
      </div>
      <div class="tile-body">
        <p class="text-muted small">{{ __('Optional “Module shortcuts” type only maps links to existing screens. Leave Custom if you just need a people/org unit.') }}</p>
        <form method="POST" action="{{ route('hotel.departments.store') }}" class="row">
          @csrf
          <div class="col-md-4 form-group mb-0">
            <label>{{ __('Name') }}</label>
            <input class="form-control" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="{{ __('e.g. Front office, Spa, Banquets') }}">
          </div>
          <div class="col-md-2 form-group mb-0">
            <label>{{ __('Code') }}</label>
            <input class="form-control" name="code" value="{{ old('code') }}" maxlength="16" placeholder="FO">
          </div>
          <div class="col-md-3 form-group mb-0">
            <label>{{ __('Module shortcuts') }}</label>
            <select class="form-control" name="department_type">
              <option value="">{{ __('None (custom)') }}</option>
              @foreach($types as $typeKey => $typeMeta)
                <option value="{{ $typeKey }}" @selected(old('department_type') === $typeKey)>{{ $typeMeta['label'] ?? $typeKey }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 form-group mb-0 d-flex align-items-end">
            <button class="btn btn-primary" type="submit">{{ __('Add department') }}</button>
          </div>
        </form>
      </div>
    </div>
  @endif

  <div class="dept-card-grid">
    @forelse($departments as $department)
      @php
        $type = $types[$department->department_type] ?? null;
      @endphp
      <div class="dept-card tile mb-0">
        <div class="dept-card__body">
          <div class="dept-card__top">
            <div>
              <div class="dept-card__code">{{ $department->code ?: '—' }}</div>
              <h5 class="dept-card__name">{{ $department->name }}</h5>
            </div>
            <span class="badge badge-secondary">{{ $department->staff_count }} {{ __('staff') }}</span>
          </div>
          <p class="dept-card__type">
            {{ $type['label'] ?? __('Custom department') }}
          </p>
          <p class="dept-card__meta">
            <strong>{{ __('Manager') }}:</strong>
            {{ $department->manager?->displayName() ?? __('Unassigned') }}
          </p>
          <div class="dept-card__action">
            <a href="{{ route('hotel.departments.show', $department) }}" class="btn btn-primary btn-sm btn-block">
              {{ __('Open department') }}
            </a>
            @if(!empty($canManage))
              <form method="POST" action="{{ route('hotel.departments.destroy', $department) }}" class="mt-2 js-swal-delete"
                data-title="{{ __('Remove department?') }}"
                data-text="{{ __('Staff will be unassigned from :name.', ['name' => $department->name]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm btn-block">{{ __('Delete') }}</button>
              </form>
            @endif
          </div>
        </div>
      </div>
    @empty
      <div class="tile mb-0" style="grid-column: 1 / -1;">
        <div class="tile-body text-muted">
          {{ __('No departments yet.') }}
          @if(!empty($canManage))
            {{ __('Add your first department above.') }}
          @endif
        </div>
      </div>
    @endforelse
  </div>
@endsection
