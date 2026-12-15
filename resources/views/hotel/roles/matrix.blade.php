@extends('layouts.app')

@section('title', __('Role permission matrix'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-table"></i> {{ __('Permission matrix') }}</h1>
      <p>{{ __('Edit role permissions in bulk') }}</p>
    </div>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'matrix'])

  <form method="POST" action="{{ route('hotel.roles.matrix.update') }}">
    @csrf
  @foreach($hotelRoles as $roleIndex => $role)
    <input type="hidden" name="matrix[{{ $roleIndex }}][role_id]" value="{{ $role->id }}">
  @endforeach

    <div class="tile">
      <div class="tile-body table-responsive">
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>{{ __('Permission') }}</th>
              @foreach($hotelRoles as $role)
                <th class="text-center">{{ $role->name }}</th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach($permissionGroups as $group => $permissions)
              <tr class="table-secondary"><th colspan="{{ $hotelRoles->count() + 1 }}">{{ __($group) }}</th></tr>
              @foreach($permissions as $key => $label)
                <tr>
                  <td><small>{{ __($label) }}</small><br><code>{{ $key }}</code></td>
                  @foreach($hotelRoles as $roleIndex => $role)
                    <td class="text-center">
                      <input type="checkbox" name="matrix[{{ $roleIndex }}][permissions][]" value="{{ $key }}" @checked(in_array($key, $role->permissionList(), true))>
                    </td>
                  @endforeach
                </tr>
              @endforeach
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="tile-footer">
        <button class="btn btn-primary" type="submit">{{ __('Save matrix') }}</button>
        <a href="{{ route('hotel.roles.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
      </div>
    </div>
  </form>
@endsection