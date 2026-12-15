@extends('layouts.app')
@section('title', $incident->incident_no)
@section('content')
@include('hotel.security.partials.flash')
<div class="tile mb-3"><div class="tile-body">
  <h2>{{ $incident->title }}</h2>
  <p>{{ $incident->description }}</p>
  <p><strong>{{ __('Status') }}:</strong> {{ $incident->status }} · {{ $incident->severity }}</p>
</div></div>
@if($canManage)
  <form method="POST" action="{{ route('hotel.security.incidents.update', $incident) }}" class="tile p-3 mb-3">@csrf @method('PUT')
    <select name="status" class="form-control mb-2"><option value="investigating">investigating</option><option value="resolved">resolved</option><option value="closed">closed</option></select>
    <textarea name="comment" class="form-control mb-2" placeholder="{{ __('Investigation note') }}"></textarea>
    <textarea name="resolution_notes" class="form-control mb-2" placeholder="{{ __('Resolution notes') }}"></textarea>
    <button class="btn btn-primary">{{ __('Update') }}</button>
  </form>
  <form method="POST" action="{{ route('hotel.security.incidents.evidence', $incident) }}" enctype="multipart/form-data" class="tile p-3">@csrf
    <input type="file" name="evidence" class="form-control mb-2" required>
    <button class="btn btn-secondary">{{ __('Attach evidence') }}</button>
  </form>
@endif
<ul class="list-group mt-3">
@foreach($incident->evidence as $file)
  <li class="list-group-item"><a href="{{ route('hotel.security.incidents.evidence.download', $file) }}">{{ $file->original_name }}</a></li>
@endforeach
</ul>
@endsection