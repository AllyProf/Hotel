@extends('layouts.app')

@section('title', __('Photos — Booking Engine'))

@push('styles')
  @include('hotel.booking-engine.partials._layout-styles')
  <style>
    .be-photo-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }
    .be-photo-card {
      width: 120px;
      border: 1px solid #e5e7eb;
      border-radius: 8px;
      overflow: hidden;
      background: #fff;
    }
    .be-photo-card img {
      width: 120px;
      height: 84px;
      object-fit: cover;
      display: block;
      background: #f3f4f6;
    }
    .be-photo-card__actions {
      display: flex;
      gap: 4px;
      padding: 6px;
    }
    .be-photo-card__actions form { margin: 0; }
    .be-photo-placeholder {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 160px;
      min-height: 84px;
      border: 1px dashed #ccc;
      border-radius: 8px;
      color: #999;
      font-size: 12px;
      padding: 8px;
      text-align: center;
    }
    .be-photo-upload {
      border: 1px solid #eee;
      border-radius: 8px;
      padding: 12px;
      background: #fafafa;
      margin-top: 10px;
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-picture-o"></i> {{ __('Booking Engine Photos') }}</h1>
      <p>{{ __('Upload room photos shown on your public booking page') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="{{ route('hotel.dashboard') }}">{{ __('PMS') }}</a></li>
      <li class="breadcrumb-item">{{ __('Photos') }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        @include('hotel.booking-engine.partials._subnav')

        <div class="tile-body">
          <p class="text-muted mb-4">
            {{ __('Upload up to :count images per room type (JPEG / PNG / WebP, up to :size each — 4K / 8K supported).', ['count' => $ui['max_photos_per_room'] ?? 8, 'size' => config('hotel_booking_engine.photos.max_label', '40MB')]) }}
            {{ __('The :primary photo is shown first on', ['primary' => __('primary')]) }}
            <a href="{{ route('book.show', $publicSlug) }}" target="_blank" rel="noopener">{{ __('Book your stay') }}</a>.
          </p>

          @forelse($rooms as $room)
            @php
              $photos = $room->photos->sortBy('sort_order')->values();
              $primary = $photos->firstWhere('is_primary', true) ?? $photos->first();
              $roomLabel = $room->display_name ?: $room->name;
            @endphp
            <div class="border rounded p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap:8px;">
                <div>
                  <h4 class="mb-0">{{ $roomLabel }}</h4>
                  <small class="text-muted">
                    {{ $photos->count() }} / {{ $ui['max_photos_per_room'] ?? 8 }} {{ __('photos') }}
                    @unless($room->is_enabled)
                      · <span class="text-danger">{{ __('Disabled') }}</span>
                    @endunless
                    @if($photos->isEmpty())
                      · <span class="text-warning">{{ __('Missing on booking page') }}</span>
                    @endif
                  </small>
                </div>
              </div>

              <div class="be-photo-grid mb-2">
                @forelse($photos as $photo)
                  <div class="be-photo-card">
                    <img src="{{ $photo->url() }}" alt="{{ $roomLabel }}">
                    <div class="be-photo-card__actions">
                      @if($primary && (int) $primary->id === (int) $photo->id)
                        <span class="badge badge-success">{{ __('Primary') }}</span>
                      @else
                        <form method="POST" action="{{ route('hotel.booking-engine.photos.primary', [$room, $photo]) }}">
                          @csrf
                          <button type="submit" class="btn btn-xs btn-outline-primary btn-sm">{{ __('Primary') }}</button>
                        </form>
                      @endif
                      <form method="POST" action="{{ route('hotel.booking-engine.photos.destroy', [$room, $photo]) }}" onsubmit="return confirm(@json(__('Remove this photo?')));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-outline-danger btn-sm">{{ __('Delete') }}</button>
                      </form>
                    </div>
                  </div>
                @empty
                  <div class="be-photo-placeholder">{{ __('No photos yet — guests see “No photo yet”') }}</div>
                @endforelse
              </div>

              @if($photos->count() < ($ui['max_photos_per_room'] ?? 8))
                <form class="be-photo-upload" method="POST" action="{{ route('hotel.booking-engine.photos.upload', $room) }}" enctype="multipart/form-data">
                  @csrf
                  <label class="control-label font-weight-bold">{{ __('Add photos to :room', ['room' => $roomLabel]) }}</label>
                  <div class="form-row align-items-end">
                    <div class="col-md-8">
                      <input type="file" name="photos[]" class="form-control-file" accept="image/jpeg,image/png,image/webp,image/jpg" multiple required>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                      <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-upload"></i> {{ __('Upload') }}
                      </button>
                    </div>
                  </div>
                </form>
              @endif
            </div>
          @empty
            <p class="text-muted mb-0">
              {{ __('No room types yet.') }}
              <a href="{{ route('hotel.rooms.create') }}">{{ __('Add a room type') }}</a>
            </p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection