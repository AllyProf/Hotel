@php
  $tasks = $payload['tasks'] ?? collect();
  $stats = $payload['stats'] ?? [];
  $checklist = config('hotel_erp_hk.inspection.checklist', []);
  $canInspect = auth()->user()->hasAnyPermission(['hk.inspect', 'hk.manage']);
@endphp

@if(!empty($stats))
  <div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
      <div class="small text-muted text-uppercase">{{ __('Awaiting inspection') }}</div>
      <div class="h4 mb-0">{{ $stats['awaiting_inspection'] ?? 0 }}</div>
    </div>
    <div class="col-6 col-md-3 mb-2">
      <div class="small text-muted text-uppercase">{{ __('Ready rooms') }}</div>
      <div class="h4 mb-0">{{ $stats['ready_rooms'] ?? 0 }}</div>
    </div>
    <div class="col-6 col-md-3 mb-2">
      <div class="small text-muted text-uppercase">{{ __('Dirty rooms') }}</div>
      <div class="h4 mb-0">{{ $stats['dirty_rooms'] ?? 0 }}</div>
    </div>
    <div class="col-6 col-md-3 mb-2">
      <div class="small text-muted text-uppercase">{{ __('HK pending') }}</div>
      <div class="h4 mb-0">{{ $stats['pending'] ?? 0 }}</div>
    </div>
  </div>
@endif

<div class="table-responsive">
  <table class="table table-hover table-bordered">
    <thead>
      <tr>
        <th>{{ __('Room') }}</th>
        <th>{{ __('Room type') }}</th>
        <th>{{ __('Task') }}</th>
        <th>{{ __('Priority') }}</th>
        <th>{{ __('Status') }}</th>
        <th>{{ __('Assigned') }}</th>
        <th>{{ __('Due') }}</th>
        <th>{{ __('Actions') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($tasks as $task)
        <tr>
          <td><strong>{{ $task->room_no }}</strong></td>
          <td>{{ $task->room_type_name ?? '—' }}</td>
          <td>{{ $task->taskTypeLabel() }}</td>
          <td>{{ $task->priorityLabel() }}</td>
          <td>
            @if($task->awaitsInspection())
              @include('hotel.erp.maintenance-hk.partials.status-badge', ['status' => 'awaiting_inspection', 'label' => __('Awaiting inspection')])
            @else
              @include('hotel.erp.maintenance-hk.partials.status-badge', ['status' => $task->status, 'label' => $task->statusLabel()])
            @endif
          </td>
          <td>{{ $task->assignee?->name ?? '—' }}</td>
          <td>{{ $task->due_at?->format('d/m/Y H:i') ?? '—' }}</td>
          <td class="text-nowrap">
            @if($task->isOpen())
              <form method="POST" action="{{ route('hotel.maintenance-hk.hk.complete', $task) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Mark cleaned') }}</button>
              </form>
            @elseif($task->awaitsInspection() && $canInspect)
              <button type="button" class="btn btn-sm btn-info" data-toggle="collapse" data-target="#hkInspect-{{ $task->id }}">
                {{ __('Inspect') }}
              </button>
            @else
              <span class="text-muted small">{{ $task->completed_at?->format('d/m/Y H:i') ?? '—' }}</span>
              @if($task->inspection_status === \App\Models\HotelHousekeepingTask::INSPECTION_PASSED)
                <span class="badge badge-success ml-1">{{ __('Ready') }}</span>
              @elseif($task->inspection_status === \App\Models\HotelHousekeepingTask::INSPECTION_FAILED)
                <span class="badge badge-danger ml-1">{{ __('Failed inspection') }}</span>
              @endif
            @endif
          </td>
        </tr>
        @if($task->awaitsInspection() && $canInspect)
          <tr class="collapse" id="hkInspect-{{ $task->id }}">
            <td colspan="8" class="bg-light">
              <form method="POST" action="{{ route('hotel.maintenance-hk.hk.inspect', $task) }}">
                @csrf
                <p class="font-weight-bold mb-2">{{ __('Inspection checklist') }} — {{ $task->room_no }}</p>
                <div class="row">
                  @foreach($checklist as $key => $label)
                    <div class="col-md-4 col-lg-3 mb-2">
                      <label class="mb-0">
                        <input type="checkbox" name="checklist[{{ $key }}]" value="1">
                        {{ __($label) }}
                      </label>
                    </div>
                  @endforeach
                </div>
                <div class="form-group mt-2">
                  <label class="mb-1">{{ __('Notes') }}</label>
                  <textarea name="notes" class="form-control form-control-sm" rows="2" maxlength="2000"></textarea>
                </div>
                <button type="submit" name="passed" value="1" class="btn btn-sm btn-success mr-2">{{ __('Approve') }}</button>
                <button type="submit" name="passed" value="0" class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button>
              </form>
            </td>
          </tr>
        @endif
      @empty
        <tr>
          <td colspan="8" class="text-center text-muted py-4">{{ __('No housekeeping tasks for this view. Dirty rooms from check-out appear here automatically.') }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
