@extends('layouts.app')

@section('title', __('Demo Leads'))

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-envelope"></i> {{ __('Demo Leads') }}</h1>
      <p>{{ __('Sales pipeline for prospective hotels') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
      <li class="breadcrumb-item">{{ __('Demo Leads') }}</li>
    </ul>
  </div>

  <div class="tile">
    <div class="tile-title-w-btn">
      <h3 class="title">{{ __('Leads') }}</h3>
      <p><a class="btn btn-primary icon-btn" href="{{ route('admin.demo-leads.create') }}"><i class="fa fa-plus"></i> {{ __('Add lead') }}</a></p>
    </div>
    <div class="tile-body">
      <form method="GET" class="form-row align-items-end mb-3">
        <div class="form-group col-md-4">
          <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Search name, email, hotel') }}">
        </div>
        <div class="form-group col-md-3">
          <select name="status" class="form-control">
            <option value="">{{ __('All statuses') }}</option>
            @foreach($statuses as $key => $label)
              <option value="{{ $key }}" @selected(request('status') === $key)>{{ __($label) }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-2">
          <button class="btn btn-primary btn-block" type="submit">{{ __('Filter') }}</button>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover table-bordered">
          <thead>
            <tr>
              <th>{{ __('Name') }}</th>
              <th>{{ __('Email') }}</th>
              <th>{{ __('Hotel') }}</th>
              <th>{{ __('Status') }}</th>
              <th>{{ __('Follow-up') }}</th>
              <th>{{ __('Actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($leads as $lead)
              <tr>
                <td>{{ $lead->name }}</td>
                <td>{{ $lead->email }}</td>
                <td>{{ $lead->hotel_name ?? '—' }}</td>
                <td><span class="badge {{ $lead->statusBadgeClass() }}">{{ __($statuses[$lead->status] ?? $lead->status) }}</span></td>
                <td>{{ $lead->next_follow_up_at?->format('Y-m-d') ?? '—' }}</td>
                <td>
                  <a href="{{ route('admin.demo-leads.edit', $lead) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                  @if($lead->status !== 'converted')
                    <a href="{{ route('admin.hotels.create', ['lead_id' => $lead->id]) }}" class="btn btn-sm btn-primary">{{ __('Convert') }}</a>
                  @endif
                  <form action="{{ route('admin.demo-leads.destroy', $lead) }}" method="POST" class="d-inline js-swal-confirm">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" data-title="{{ __('Delete lead?') }}" data-confirm="{{ __('Delete') }}">{{ __('Delete') }}</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">{{ __('No leads yet.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $leads->links() }}
    </div>
  </div>
@endsection
