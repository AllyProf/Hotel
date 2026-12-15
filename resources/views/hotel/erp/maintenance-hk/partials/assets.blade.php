<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Asset #') }}</th><th>{{ __('Name') }}</th><th>{{ __('Location') }}</th><th>{{ __('Status') }}</th></tr></thead>
  <tbody>
    @forelse($payload['assets'] ?? [] as $asset)
      <tr>
        <td>{{ $asset->asset_number }}</td>
        <td>{{ $asset->name }}</td>
        <td>{{ $asset->location }}</td>
        <td>{{ $asset->status }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No assets yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@if(auth()->user()->hasAnyPermission(['hk.assets.manage', 'hk.manage']))
<form method="POST" action="{{ route('hotel.maintenance-hk.assets.store') }}" class="card card-body mt-3">@csrf
  <div class="row g-2">
    <div class="col-md-2"><input name="asset_number" class="form-control" placeholder="{{ __('Asset #') }}" required></div>
    <div class="col-md-3"><input name="name" class="form-control" placeholder="{{ __('Name') }}" required></div>
    <div class="col-md-3"><input name="location" class="form-control" placeholder="{{ __('Location') }}"></div>
    <div class="col-md-2"><button class="btn btn-primary">{{ __('Add') }}</button></div>
  </div>
</form>
@endif