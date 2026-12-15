@extends('layouts.app')
@section('title', __('Kitchen display'))
@section('content')
<div class="app-title"><div><h1><i class="fa fa-fire"></i> {{ __('Kitchen display') }}</h1></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row">
@foreach($columns as $col)
  @php
    $bucket = $orders->filter(function ($order) use ($col) {
        if ($col === 'pending') {
            return in_array($order->kitchen_status, [null, 'pending'], true);
        }
        return $order->kitchen_status === $col;
    });
  @endphp
  <div class="col-md">
    <div class="card mb-3">
      <div class="card-header text-uppercase small">{{ __(config('hotel_ops.kitchen_statuses.'.$col, $col)) }}</div>
      <ul class="list-group list-group-flush">
        @forelse($bucket as $order)
          <li class="list-group-item">
            <strong>{{ $order->order_no }}</strong><br>
            <small>{{ $order->service?->name }} · {{ $order->waiter?->name }}</small>
            <form method="POST" action="{{ route('hotel.pos.kitchen.status', $order) }}" class="mt-2">@csrf
              <select name="kitchen_status" class="form-control form-control-sm" onchange="this.form.submit()">
                @foreach(config('hotel_ops.kitchen_statuses', []) as $k => $label)
                  <option value="{{ $k }}" @selected($order->kitchen_status === $k)>{{ __($label) }}</option>
                @endforeach
              </select>
            </form>
          </li>
        @empty
          <li class="list-group-item text-muted small">{{ __('None') }}</li>
        @endforelse
      </ul>
    </div>
  </div>
@endforeach
</div>
@endsection