@extends('layouts.app')
@section('title', __('CRM Leads'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-address-book"></i> {{ __('CRM leads') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Name') }}</th><th>{{ __('Status') }}</th><th>{{ __('Owner') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($leads as $lead)
    <tr>
      <td>{{ $lead->reference }}</td>
      <td>{{ $lead->name }}<br><small>{{ $lead->organization }}</small></td>
      <td>{{ $lead->status }}</td>
      <td>{{ $lead->owner?->name }}</td>
      <td>
        @if(auth()->user()->hasPermission('crm.manage'))
          <form method="POST" action="{{ route('hotel.crm.leads.update', $lead) }}" class="d-inline">@csrf @method('PUT')
            <input type="hidden" name="status" value="contacted">
            <button class="btn btn-sm btn-outline-primary">{{ __('Mark contacted') }}</button>
          </form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('No leads yet.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@if(auth()->user()->hasPermission('crm.manage'))
<form method="POST" action="{{ route('hotel.crm.leads.store') }}" class="card card-body mt-3">@csrf
  <div class="row g-2">
    <div class="col-md-3"><input name="name" class="form-control" placeholder="{{ __('Name') }}" required></div>
    <div class="col-md-3"><input name="email" class="form-control" placeholder="{{ __('Email') }}"></div>
    <div class="col-md-2"><input name="phone" class="form-control" placeholder="{{ __('Phone') }}"></div>
    <div class="col-md-2"><input name="estimated_value" class="form-control" placeholder="{{ __('Value') }}"></div>
    <div class="col-md-2"><button class="btn btn-primary">{{ __('Add lead') }}</button></div>
  </div>
</form>
@endif
@endsection