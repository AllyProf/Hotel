@extends('layouts.app')
@section('title', __('Linen plant'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-recycle"></i> {{ __('Linen batches') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Status') }}</th><th>{{ __('Items') }}</th><th>{{ __('Location') }}</th><th></th></tr></thead>
  <tbody>
  @forelse($batches as $batch)
    <tr>
      <td>{{ $batch->reference }}</td>
      <td>{{ $statuses[$batch->status] ?? $batch->status }}</td>
      <td>{{ $batch->item_count }}</td>
      <td>{{ $batch->source_location }}</td>
      <td>
        @if($batch->status !== 'distributed' && auth()->user()->hasAnyPermission(['linen.manage', 'hk.manage']))
          <form method="POST" action="{{ route('hotel.linen.batches.advance', $batch) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-primary">{{ __('Next step') }}</button>
          </form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-muted">{{ __('No batches.') }}</td></tr>
  @endforelse
  </tbody>
</table>
@if(auth()->user()->hasAnyPermission(['linen.manage', 'hk.manage']))
<form method="POST" action="{{ route('hotel.linen.batches.store') }}" class="card card-body">@csrf
  <input name="source_location" class="form-control mb-2" placeholder="{{ __('Source location') }}">
  <input type="hidden" name="items[0][item_type]" value="sheets">
  <input type="hidden" name="items[0][quantity]" value="10">
  <button class="btn btn-primary">{{ __('Collect batch') }}</button>
</form>
@endif
@endsection