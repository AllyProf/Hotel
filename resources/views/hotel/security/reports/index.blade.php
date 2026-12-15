@extends('layouts.app')
@section('title', __('Security Reports'))
@section('content')
@php $s = $summary; @endphp
<div class="app-title"><div><h1><i class="fa fa-bar-chart"></i> {{ __('Security reports') }}</h1></div></div>
<form method="GET" class="form-inline mb-3">
  <input type="date" name="from" value="{{ $from }}" class="form-control mr-2">
  <input type="date" name="to" value="{{ $to }}" class="form-control mr-2">
  <button class="btn btn-primary">{{ __('Run') }}</button>
</form>
<div class="row">
@foreach([
  __('Incidents') => $s['incidentsTotal'],
  __('Access events') => $s['accessEvents'],
  __('Access denied') => $s['accessDenied'],
  __('Visitors checked in') => $s['visitorsCheckedIn'],
  __('Patrols scheduled') => $s['patrolsScheduled'],
  __('Patrols completed') => $s['patrolsCompleted'],
] as $label => $value)
  <div class="col-md-4 mb-3"><div class="tile text-center p-3"><div class="small text-muted">{{ $label }}</div><h3>{{ $value }}</h3></div></div>
@endforeach
</div>
@endsection