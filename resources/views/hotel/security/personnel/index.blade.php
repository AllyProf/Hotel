@extends('layouts.app')
@section('title', __('Security Personnel'))
@section('content')
  <div class="app-title"><div><h1><i class="fa fa-users"></i> {{ __('Security Personnel') }}</h1></div></div>
  @include('hotel.security.partials.flash')
  <div class="row">
    <div class="col-lg-5 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Enroll staff') }}</h3>
        <div class="tile-body">
          <form method="POST" action="{{ route('hotel.security.personnel.store') }}">
            @csrf
            <div class="form-group">
              <label>{{ __('Staff user') }}</label>
              <select name="user_id" class="form-control" required>
                <option value="">{{ __('Select…') }}</option>
                @foreach($staffOptions as $u)
                  <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
              </select>
            </div>
            <div class="form-group">
              <label>{{ __('Security role') }}</label>
              <select name="security_role" class="form-control" required>
                @foreach($roles as $key => $label)
                  <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group"><label>{{ __('Notes') }}</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            <button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> {{ __('Enroll') }}</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-lg-7 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Enrolled personnel') }}</h3>
        <table class="table table-hover mb-0">
          <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
          <tbody>
          @foreach($personnel as $row)
            <tr>
              <td>
                @if($row->user)
                  <a href="{{ route('hotel.staff.show', $row->user) }}">{{ $row->user->name }}</a>
                @else
                  —
                @endif
              </td>
              <td>{{ $roles[$row->security_role] ?? $row->security_role }}</td>
              <td>{{ $row->status }}</td>
              <td>
                <form method="POST" action="{{ route('hotel.security.personnel.update', $row) }}" class="form-inline">
                  @csrf @method('PUT')
                  <select name="security_role" class="form-control form-control-sm mr-1">
                    @foreach($roles as $key => $label)
                      <option value="{{ $key }}" @selected($row->security_role === $key)>{{ $label }}</option>
                    @endforeach
                  </select>
                  <select name="status" class="form-control form-control-sm mr-1">
                    <option value="active" @selected($row->status === 'active')>active</option>
                    <option value="suspended" @selected($row->status === 'suspended')>suspended</option>
                  </select>
                  <button class="btn btn-sm btn-secondary">{{ __('Save') }}</button>
                </form>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection