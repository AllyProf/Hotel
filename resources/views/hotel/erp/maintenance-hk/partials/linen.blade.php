@php $statuses = config('hotel_ops.linen_batch_statuses', []); @endphp
<table class="table table-hover table-sm">
  <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Status') }}</th><th>{{ __('Items') }}</th><th></th></tr></thead>
  <tbody>
    @forelse($payload['batches'] ?? [] as $batch)
      <tr>
        <td>{{ $batch->reference }}</td>
        <td>{{ $statuses[$batch->status] ?? $batch->status }}</td>
        <td>{{ $batch->item_count }}</td>
        <td>
          <a href="{{ route('hotel.linen.index') }}" class="btn btn-sm btn-link">{{ __('Open plant') }}</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No linen batches.') }}</td></tr>
    @endforelse
  </tbody>
</table>