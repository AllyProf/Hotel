@extends('layouts.app')

@section('title', __('Subscription Plans'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-credit-card"></i> {{ __('Subscription Plans') }}</h1>
      <p>{{ __('Manage plans and enabled hotel modules') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item"><a href="#">{{ __('Plans') }}</a></li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-title-w-btn">
          <h3 class="title">{{ __('All Plans') }}</h3>
          <p>
            <a class="btn btn-primary icon-btn" href="{{ route('admin.plans.create') }}">
              <i class="fa fa-plus"></i> {{ __('Create Plan') }}
            </a>
          </p>
        </div>
        <div class="tile-body">
          <div class="table-responsive">
            <table class="table table-hover table-bordered">
              <thead>
                <tr>
                  <th>{{ __('Plan') }}</th>
                  <th>{{ __('Price') }}</th>
                  <th>{{ __('Limits') }}</th>
                  <th>{{ __('Features') }}</th>
                  <th>{{ __('Hotels') }}</th>
                  <th>{{ __('Status') }}</th>
                  <th>{{ __('Actions') }}</th>
                </tr>
              </thead>
              <tbody>
                @forelse($plans as $plan)
                  <tr>
                    <td>
                      <strong>{{ $plan->name }}</strong>
                      @if($plan->description)
                        <br><small class="text-muted">{{ $plan->description }}</small>
                      @endif
                    </td>
                    <td>{{ $plan->billingLabel() }}</td>
                    <td>{{ $plan->roomsLimitLabel() }}<br>{{ $plan->usersLimitLabel() }}<br>{{ $plan->branchesLimitLabel() }}</td>
                    <td>
                      @if($plan->enabledFeatureLabels())
                        <small>{{ __(':count modules enabled', ['count' => count($plan->enabledFeatureLabels())]) }}</small>
                        <ul class="mb-0 pl-3">
                          @foreach(array_slice($plan->enabledFeatureLabels(), 0, 3) as $feature)
                            <li><small>{{ $feature }}</small></li>
                          @endforeach
                          @if(count($plan->enabledFeatureLabels()) > 3)
                            <li><small class="text-muted">{{ __('+:count more', ['count' => count($plan->enabledFeatureLabels()) - 3]) }}</small></li>
                          @endif
                        </ul>
                      @else
                        <span class="text-muted">—</span>
                      @endif
                    </td>
                    <td>{{ $plan->hotels_count }}</td>
                    <td>
                      @if($plan->is_active)
                        <span class="badge badge-primary">{{ __('Active') }}</span>
                      @else
                        <span class="badge badge-secondary">{{ __('Inactive') }}</span>
                      @endif
                    </td>
                    <td>
                      <a class="btn btn-sm btn-primary" href="{{ route('admin.plans.edit', $plan) }}">
                        <i class="fa fa-edit"></i> {{ __('Edit') }}
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                      {{ __('No plans yet.') }} <a href="{{ route('admin.plans.create') }}">{{ __('Create the first plan') }}</a>.
                    </td>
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