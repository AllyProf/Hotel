<h5 class="mb-2">{{ __('Due soon') }}</h5>
<table class="table table-sm table-hover mb-4">
  <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Next due') }}</th><th></th></tr></thead>
  <tbody>
    @forelse($payload['due'] ?? [] as $row)
      <tr>
        <td>{{ $row->title }}</td>
        <td>{{ $row->next_due_on?->format('Y-m-d') }}</td>
        <td>
          @if(auth()->user()->hasAnyPermission(['hk.pm.manage', 'hk.manage']))
            <form method="POST" action="{{ route('hotel.maintenance-hk.pm.complete', $row) }}" class="d-inline">@csrf
              <button class="btn btn-sm btn-success">{{ __('Complete') }}</button>
            </form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="3" class="text-muted">{{ __('Nothing due in the next 14 days.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@if(auth()->user()->hasAnyPermission(['hk.pm.manage', 'hk.manage']))
<form method="POST" action="{{ route('hotel.maintenance-hk.pm.store') }}" class="card card-body">@csrf
  <button type="button" class="btn btn-link p-0 mb-2" data-toggle="collapse" data-target="#pm-form">{{ __('New schedule') }}</button>
  <div id="pm-form" class="collapse show row g-2">
    <div class="col-md-4"><input name="title" class="form-control" placeholder="{{ __('Title') }}" required></div>
    <div class="col-md-3">
      <select name="frequency" class="form-control">
        @foreach(config('hotel_ops.pm_frequencies', []) as $key => $_)
          <option value="{{ $key }}">{{ ucfirst($key) }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary">{{ __('Save') }}</button></div>
  </div>
</form>
@endif