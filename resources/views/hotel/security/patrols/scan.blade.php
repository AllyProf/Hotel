@extends('layouts.app')
@section('title', __('Scan checkpoint'))
@section('content')
<div class="tile"><div class="tile-body">
  <h3>{{ $checkpoint->name }}</h3>
  <p>{{ $checkpoint->location }}</p>
  <form method="POST" action="{{ route('hotel.security.patrols.scan') }}">@csrf
    <input type="hidden" name="checkpoint_public_id" value="{{ $checkpoint->public_id }}">
    <button class="btn btn-success btn-lg" type="submit">{{ __('Confirm scan') }}</button>
  </form>
</div></div>
@endsection