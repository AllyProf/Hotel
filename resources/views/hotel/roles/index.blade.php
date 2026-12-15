@extends('layouts.app')

@section('title', __('Roles & Permissions'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-shield"></i> {{ __('Roles & Permissions') }}</h1>
      <p>{{ __('Control what each staff role can access') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Roles') }}</li>
    </ul>
  </div>

  @include('hotel.partials._user-mgmt-nav', ['active' => 'roles'])

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title">{{ __('All Roles') }}</h3>
          <p>
            <a class="btn btn-outline-primary" href="{{ route('hotel.roles.matrix') }}">
              <i class="fa fa-th"></i> {{ __('Permissions matrix') }}
            </a>
            <a class="btn btn-outline-primary" href="{{ route('hotel.roles.assignments') }}">
              <i class="fa fa-users"></i> {{ __('Role assignments') }}
            </a>
            <a class="btn btn-primary icon-btn" href="{{ route('hotel.roles.create') }}">
              <i class="fa fa-plus"></i> {{ __('Create Role') }}
            </a>
          </p>
        </div>
        <div class="tile-body">
          <div class="table-responsive">
            <table class="table table-hover table-bordered">
              <thead>
                <tr>
                  <th>{{ __('Role') }}</th>
                  <th>{{ __('Staff assigned') }}</th>
                  <th>{{ __('Permissions') }}</th>
                  <th>{{ __('Type') }}</th>
                  <th>{{ __('Actions') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($roles as $role)
                  <tr>
                    <td>
                      <strong>{{ $role->name }}</strong>
                      @if($role->description)
                        <br><small class="text-muted">{{ $role->description }}</small>
                      @endif
                    </td>
                    <td>{{ $role->users_count }}</td>
                    <td>
                      {{ count($role->permissionList()) }} permissions
                      @if($role->users_count > 0)
                        <br><small class="text-muted">{{ __('Controls sidebar for assigned staff') }}</small>
                      @endif
                    </td>
                    <td>
                      @if($role->is_system)
                        <span class="badge badge-info">{{ __('System') }}</span>
                      @else
                        <span class="badge badge-secondary">{{ __('Custom') }}</span>
                      @endif
                    </td>
                    <td>
                      <a class="btn btn-sm btn-primary" href="{{ route('hotel.roles.edit', $role) }}">
                        <i class="fa fa-edit"></i> {{ __('Edit') }}
                      </a>
                      @if(! $role->is_system)
                        <form action="{{ route('hotel.roles.destroy', $role) }}" method="POST" class="d-inline js-swal-delete">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-danger" data-title="{{ __('Delete role?') }}" data-text="This will permanently remove {{ $role->name }}.">
                            <i class="fa fa-trash"></i>
                          </button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">{{ __('No roles yet.') }}</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
