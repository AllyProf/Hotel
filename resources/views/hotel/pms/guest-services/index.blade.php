@extends('layouts.app')

@section('title', __('Guest Services'))

@push('styles')
  @include('hotel.partials.brand-tab-styles')
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1>
        <i class="fa fa-bell-o"></i>
        {{ __('Guest Services') }}
        <small class="text-muted">{{ __('Requests & follow-ups') }}</small>
      </h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('Guest Services') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-title-w-btn">
          <div>
            <h3 class="title mb-1">{{ __('Service requests') }}</h3>
            <p class="text-muted small mb-0">
              {{ __('Log guest inquiries, complaints, wake-up calls, and other on-property requests.') }}
              @if($openCount > 0)
                <span class="badge badge-warning ml-1">{{ $openCount }} {{ __('open') }}</span>
              @endif
            </p>
          </div>
          <p class="mb-0">
            @if(auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']))
              <button type="button" class="btn btn-primary icon-btn" data-toggle="modal" data-target="#gsrCreateModal">
                <i class="fa fa-plus"></i> {{ __('New request') }}
              </button>
            @endif
          </p>
        </div>

        <div class="tile-body">
          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
          @endif

          <ul class="nav nav-pills pms-brand-tabs mb-4">
            @foreach(['open' => __('Open'), 'done' => __('Closed'), 'all' => __('All')] as $fKey => $fLabel)
              <li class="nav-item">
                <a class="nav-link {{ $filter === $fKey ? 'active' : '' }}"
                  href="{{ route('hotel.guest-services.index', ['filter' => $fKey]) }}">{{ $fLabel }}</a>
              </li>
            @endforeach
          </ul>

          <div class="table-responsive">
            <table class="table table-hover table-bordered">
              <thead>
                <tr>
                  <th>{{ __('Reference') }}</th>
                  <th>{{ __('Type') }}</th>
                  <th>{{ __('Title') }}</th>
                  <th>{{ __('Room') }}</th>
                  <th>{{ __('Priority') }}</th>
                  <th>{{ __('Status') }}</th>
                  <th>{{ __('Assigned') }}</th>
                  <th>{{ __('Logged') }}</th>
                  <th>{{ __('Actions') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($requests as $req)
                  <tr>
                    <td><strong>{{ $req->reference }}</strong></td>
                    <td>{{ $req->typeLabel() }}</td>
                    <td>
                      {{ $req->title }}
                      @if($req->description)
                        <span class="d-block text-muted small">{{ \Illuminate\Support\Str::limit($req->description, 80) }}</span>
                      @endif
                    </td>
                    <td>{{ $req->room_no ?? '—' }}</td>
                    <td>{{ $req->priorityLabel() }}</td>
                    <td>{{ $req->statusLabel() }}</td>
                    <td>{{ $req->assignee?->name ?? '—' }}</td>
                    <td>{{ $req->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="text-nowrap">
                      @if($req->isOpen() && auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']))
                        <form method="POST" action="{{ route('hotel.guest-services.complete', $req) }}" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-success">{{ __('Complete') }}</button>
                        </form>
                      @else
                        <span class="text-muted small">—</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-4">{{ __('No guest service requests for this view.') }}</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  @if(auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']))
    <div class="modal fade" id="gsrCreateModal" tabindex="-1" role="dialog" aria-labelledby="gsrCreateModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route('hotel.guest-services.store') }}" class="modal-content">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="gsrCreateModalLabel">{{ __('New guest service request') }}</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 form-group">
                <label>{{ __('Request type') }}</label>
                <select name="request_type" class="form-control" required>
                  @foreach($types as $key => $label)
                    <option value="{{ $key }}">{{ __($label) }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 form-group">
                <label>{{ __('Priority') }}</label>
                <select name="priority" class="form-control" required>
                  @foreach($priorities as $key => $label)
                    <option value="{{ $key }}" @selected($key === 'normal')>{{ __($label) }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="form-group">
              <label>{{ __('Title') }}</label>
              <input type="text" name="title" class="form-control" maxlength="255" required>
            </div>
            <div class="form-group">
              <label>{{ __('Description') }}</label>
              <textarea name="description" class="form-control" rows="3" maxlength="5000"></textarea>
            </div>
            <div class="row">
              <div class="col-md-6 form-group">
                <label>{{ __('Room unit') }}</label>
                <select name="hotel_room_unit_id" class="form-control">
                  <option value="">{{ __('— Not linked —') }}</option>
                  @foreach($roomUnits as $unit)
                    <option value="{{ $unit['value'] }}">{{ $unit['label'] }} ({{ $unit['room_type'] }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 form-group">
                <label>{{ __('Room no. (free text)') }}</label>
                <input type="text" name="room_no" class="form-control" maxlength="64">
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 form-group">
                <label>{{ __('Department') }}</label>
                <select name="department" class="form-control">
                  <option value="">{{ __('— Auto —') }}</option>
                  @foreach($departments as $key => $label)
                    <option value="{{ $key }}">{{ __($label) }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 form-group">
                <label>{{ __('Due by') }}</label>
                <input type="datetime-local" name="due_at" class="form-control">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('Submit request') }}</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endsection